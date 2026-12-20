<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockOpnameStatus;
use App\Models\Inventory;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockOpnameService
{
    /**
     * @return array{total_sessions: int, draft_count: int, completed_count: int, discrepancy_items_count: int}
     */
    public function getSummaryStats(?int $storeId = null): array
    {
        $sessionQuery = StockOpname::query();
        $discrepancyQuery = StockOpnameItem::query()
            ->join('stock_opnames', 'stock_opnames.id', '=', 'stock_opname_items.stock_opname_id')
            ->where('stock_opnames.status', '!=', StockOpnameStatus::Cancelled->value)
            ->where('stock_opname_items.difference', '!=', 0);

        if ($storeId !== null) {
            $sessionQuery->where('store_id', $storeId);
            $discrepancyQuery->where('stock_opnames.store_id', $storeId);
        }

        return [
            'total_sessions' => (clone $sessionQuery)->count(),
            'draft_count' => (clone $sessionQuery)->where('status', StockOpnameStatus::Draft->value)->count(),
            'completed_count' => (clone $sessionQuery)->where('status', StockOpnameStatus::Completed->value)->count(),
            'discrepancy_items_count' => $discrepancyQuery->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listOpnames(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = StockOpname::query()
            ->with(['store', 'conductor'])
            ->withCount('items')
            ->withCount([
                'items as discrepancy_count' => fn ($subQuery) => $subQuery->where('difference', '!=', 0),
            ]);

        if (! empty($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('opname_date', '>=', Carbon::parse((string) $filters['date_from'])->toDateString());
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('opname_date', '<=', Carbon::parse((string) $filters['date_to'])->toDateString());
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('reference_number', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        return $query
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{stores: Collection<int, Store>, variants: Collection<int, ProductVariant>, stock_map: array<string, array<string, int>>}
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
            ->with(['product.category', 'color', 'size', 'inventories'])
            ->orderBy('products.product_category_id')
            ->orderBy('products.name')
            ->orderBy('colors.name')
            ->orderBy('sizes.sort_order')
            ->get();

        $stockMap = [];
        foreach ($variants as $variant) {
            foreach ($variant->inventories as $inventory) {
                $stockMap[(string) $inventory->store_id][(string) $variant->id] = $inventory->quantity;
            }
        }

        return [
            'stores' => $stores,
            'variants' => $variants,
            'stock_map' => $stockMap,
        ];
    }

    /**
     * Create a draft stock opname session capturing current system counts
     * alongside physical shelf counts for discrepancy review prior to finalizing.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOpname(array $data, User $actor): StockOpname
    {
        return DB::transaction(function () use ($data, $actor): StockOpname {
            $storeId = (int) $data['store_id'];
            $opnameDate = Carbon::parse((string) $data['opname_date']);
            $referenceNumber = $this->generateReferenceNumber($opnameDate);
            $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null;

            $opname = StockOpname::create([
                'reference_number' => $referenceNumber,
                'store_id' => $storeId,
                'conducted_by' => $actor->id,
                'opname_date' => $opnameDate->toDateString(),
                'status' => StockOpnameStatus::Draft,
                'notes' => $notes,
            ]);

            foreach ($data['items'] as $itemData) {
                $variantId = (int) $itemData['product_variant_id'];
                $physicalQuantity = (int) $itemData['physical_quantity'];
                $itemNotes = isset($itemData['notes']) && trim((string) $itemData['notes']) !== ''
                    ? trim((string) $itemData['notes'])
                    : null;

                $systemQuantity = (int) (Inventory::query()
                    ->where('product_variant_id', $variantId)
                    ->where('store_id', $storeId)
                    ->value('quantity') ?? 0);

                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'product_variant_id' => $variantId,
                    'system_quantity' => $systemQuantity,
                    'physical_quantity' => $physicalQuantity,
                    'difference' => $physicalQuantity - $systemQuantity,
                    'notes' => $itemNotes,
                ]);
            }

            return $opname->load([
                'store',
                'conductor',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    /**
     * Finalize a draft stock opname session, reconciling inventories to physical
     * quantities and logging opname stock movements only for non-zero discrepancies.
     */
    public function finalizeOpname(StockOpname $opname, User $actor): StockOpname
    {
        return DB::transaction(function () use ($opname, $actor): StockOpname {
            /** @var StockOpname $lockedOpname */
            $lockedOpname = StockOpname::query()
                ->with('items.productVariant')
                ->lockForUpdate()
                ->findOrFail($opname->id);

            if (! $lockedOpname->isDraft()) {
                throw new \DomainException('Only draft stock opname sessions can be finalized.');
            }

            $occurredAt = now();

            foreach ($lockedOpname->items as $item) {
                Inventory::firstOrCreate(
                    [
                        'product_variant_id' => $item->product_variant_id,
                        'store_id' => $lockedOpname->store_id,
                    ],
                    [
                        'quantity' => 0,
                        'minimum_stock' => 0,
                    ]
                );

                /** @var Inventory $inventory */
                $inventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->where('store_id', $lockedOpname->store_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $systemBefore = $inventory->quantity;
                $difference = $item->physical_quantity - $systemBefore;

                $item->update([
                    'system_quantity' => $systemBefore,
                    'difference' => $difference,
                ]);

                if ($difference === 0) {
                    continue;
                }

                $inventory->quantity = $item->physical_quantity;
                $inventory->save();

                StockMovement::create([
                    'store_id' => $lockedOpname->store_id,
                    'product_variant_id' => $item->product_variant_id,
                    'user_id' => $actor->id,
                    'movement_type' => StockMovementType::Opname->value,
                    'quantity_before' => $systemBefore,
                    'quantity_change' => $difference,
                    'quantity_after' => $item->physical_quantity,
                    'reference_type' => StockOpname::class,
                    'reference_id' => $lockedOpname->id,
                    'notes' => $item->notes ?? $lockedOpname->notes ?? "Stock opname {$lockedOpname->reference_number}",
                    'occurred_at' => $occurredAt,
                ]);
            }

            $lockedOpname->update([
                'status' => StockOpnameStatus::Completed,
            ]);

            return $lockedOpname->fresh([
                'store',
                'conductor',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    /**
     * Cancel a draft stock opname session without modifying inventory or movements.
     */
    public function cancelOpname(StockOpname $opname): StockOpname
    {
        return DB::transaction(function () use ($opname): StockOpname {
            /** @var StockOpname $lockedOpname */
            $lockedOpname = StockOpname::query()
                ->lockForUpdate()
                ->findOrFail($opname->id);

            if (! $lockedOpname->isDraft()) {
                throw new \DomainException('Only draft stock opname sessions can be cancelled.');
            }

            $lockedOpname->update([
                'status' => StockOpnameStatus::Cancelled,
            ]);

            return $lockedOpname->fresh([
                'store',
                'conductor',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    /**
     * Gather ordered inventory rows for a printable blank physical count sheet.
     *
     * @return array{store: Store, category: ?ProductCategory, rows: Collection<int, Inventory>, generated_at: Carbon}
     */
    public function getCountSheetData(?int $storeId = null, ?int $categoryId = null): array
    {
        $store = $storeId !== null
            ? Store::query()->active()->findOrFail($storeId)
            : Store::query()->active()->orderBy('id')->firstOrFail();

        $category = $categoryId !== null
            ? ProductCategory::query()->find($categoryId)
            : null;

        $rows = Inventory::query()
            ->select('inventories.*')
            ->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('colors', 'colors.id', '=', 'product_variants.color_id')
            ->join('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->where('inventories.store_id', $store->id)
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->when($category !== null, fn ($query) => $query->where('products.product_category_id', $category->id))
            ->with([
                'productVariant.product.category',
                'productVariant.color',
                'productVariant.size',
            ])
            ->orderBy('products.product_category_id')
            ->orderBy('products.name')
            ->orderBy('colors.name')
            ->orderBy('sizes.sort_order')
            ->get();

        return [
            'store' => $store,
            'category' => $category,
            'rows' => $rows,
            'generated_at' => now(),
        ];
    }

    private function generateReferenceNumber(Carbon $date): string
    {
        $prefix = sprintf('OPN-%s-', $date->format('Ymd'));

        $latest = StockOpname::query()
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
