<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockReceivingStatus;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockReceivingService
{
    /**
     * @return array{total_batches: int, total_units_received: int, batches_this_month: int, barito_units: int, kerobokan_units: int}
     */
    public function getSummaryStats(?int $storeId = null): array
    {
        $batchQuery = StockReceiving::query();
        $itemQuery = StockReceivingItem::query()
            ->join('stock_receivings', 'stock_receivings.id', '=', 'stock_receiving_items.stock_receiving_id');

        if ($storeId !== null) {
            $batchQuery->where('store_id', $storeId);
            $itemQuery->where('stock_receivings.store_id', $storeId);
        }

        $storeTotals = StockReceivingItem::query()
            ->join('stock_receivings', 'stock_receivings.id', '=', 'stock_receiving_items.stock_receiving_id')
            ->join('stores', 'stores.id', '=', 'stock_receivings.store_id')
            ->selectRaw('stores.code as store_code, COALESCE(SUM(stock_receiving_items.quantity), 0) as total_quantity')
            ->groupBy('stores.code')
            ->pluck('total_quantity', 'store_code');

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        return [
            'total_batches' => (clone $batchQuery)->count(),
            'total_units_received' => (int) $itemQuery->sum('stock_receiving_items.quantity'),
            'batches_this_month' => (clone $batchQuery)
                ->whereBetween('received_at', [$monthStart, $monthEnd])
                ->count(),
            'barito_units' => (int) ($storeTotals['BRT'] ?? 0),
            'kerobokan_units' => (int) ($storeTotals['KRB'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listReceivings(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = StockReceiving::query()
            ->with(['store', 'receiver'])
            ->withCount('items')
            ->withSum('items', 'quantity');

        if (! empty($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->where('received_at', '>=', Carbon::parse((string) $filters['date_from'])->startOfDay());
        }

        if (! empty($filters['date_to'])) {
            $query->where('received_at', '<=', Carbon::parse((string) $filters['date_to'])->endOfDay());
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('reference_number', 'like', $term)
                    ->orWhere('source_note', 'like', $term);
            });
        }

        return $query
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{stores: Collection<int, Store>, variants: Collection<int, ProductVariant>}
     */
    public function getFormOptions(): array
    {
        $stores = Store::query()->active()->orderBy('id')->get();

        $variants = ProductVariant::query()
            ->select('product_variants.*')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('colors', 'colors.id', '=', 'product_variants.color_id')
            ->join('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->with(['product.category', 'color', 'size'])
            ->orderBy('products.product_category_id')
            ->orderBy('products.name')
            ->orderBy('colors.name')
            ->orderBy('sizes.sort_order')
            ->get();

        return [
            'stores' => $stores,
            'variants' => $variants,
        ];
    }

    /**
     * Record an inbound stock receiving batch, increment target store inventories,
     * and append immutable stock movement audit entries atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordReceiving(array $data, User $actor): StockReceiving
    {
        return DB::transaction(function () use ($data, $actor): StockReceiving {
            $storeId = (int) $data['store_id'];
            $receivedAt = Carbon::parse((string) $data['received_at']);
            $referenceNumber = $this->generateReferenceNumber($receivedAt);

            $sourceNote = isset($data['source_note']) && trim((string) $data['source_note']) !== ''
                ? trim((string) $data['source_note'])
                : null;
            $batchNotes = isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null;

            $receiving = StockReceiving::create([
                'reference_number' => $referenceNumber,
                'store_id' => $storeId,
                'received_by' => $actor->id,
                'received_at' => $receivedAt,
                'source_note' => $sourceNote,
                'notes' => $batchNotes,
                'status' => StockReceivingStatus::Completed,
            ]);

            foreach ($data['items'] as $itemData) {
                $variantId = (int) $itemData['product_variant_id'];
                $quantity = (int) $itemData['quantity'];
                $itemNotes = isset($itemData['notes']) && trim((string) $itemData['notes']) !== ''
                    ? trim((string) $itemData['notes'])
                    : null;

                StockReceivingItem::create([
                    'stock_receiving_id' => $receiving->id,
                    'product_variant_id' => $variantId,
                    'quantity' => $quantity,
                    'notes' => $itemNotes,
                ]);

                Inventory::firstOrCreate(
                    [
                        'product_variant_id' => $variantId,
                        'store_id' => $storeId,
                    ],
                    [
                        'quantity' => 0,
                        'minimum_stock' => 0,
                    ]
                );

                /** @var Inventory $inventory */
                $inventory = Inventory::query()
                    ->where('product_variant_id', $variantId)
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $before = $inventory->quantity;
                $after = $before + $quantity;

                $inventory->quantity = $after;
                $inventory->save();

                StockMovement::create([
                    'store_id' => $storeId,
                    'product_variant_id' => $variantId,
                    'user_id' => $actor->id,
                    'movement_type' => StockMovementType::Receiving->value,
                    'quantity_before' => $before,
                    'quantity_change' => $quantity,
                    'quantity_after' => $after,
                    'reference_type' => StockReceiving::class,
                    'reference_id' => $receiving->id,
                    'notes' => $itemNotes ?? $sourceNote ?? $batchNotes,
                    'occurred_at' => $receivedAt,
                ]);
            }

            return $receiving->load([
                'store',
                'receiver',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    private function generateReferenceNumber(Carbon $date): string
    {
        $prefix = sprintf('RCV-%s-', $date->format('Ymd'));

        $latest = StockReceiving::query()
            ->where('reference_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSequence = 1;
        if ($latest !== null) {
            $suffix = substr((string) $latest, strlen($prefix));
            $nextSequence = ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
        }

        return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
