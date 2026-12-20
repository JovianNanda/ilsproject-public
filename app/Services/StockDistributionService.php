<?php

namespace App\Services;

use App\Enums\StockDistributionStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockDistribution;
use App\Models\StockDistributionItem;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockDistributionService
{
    /**
     * @return array{total_distributions: int, in_transit_count: int, received_count: int, total_units_sent: int}
     */
    public function getSummaryStats(): array
    {
        $totalUnitsSent = StockDistributionItem::query()
            ->join('stock_distributions', 'stock_distributions.id', '=', 'stock_distribution_items.stock_distribution_id')
            ->where('stock_distributions.status', '!=', StockDistributionStatus::Cancelled->value)
            ->sum('stock_distribution_items.quantity_sent');

        return [
            'total_distributions' => StockDistribution::query()->count(),
            'in_transit_count' => StockDistribution::query()
                ->where('status', StockDistributionStatus::InTransit->value)
                ->count(),
            'received_count' => StockDistribution::query()
                ->where('status', StockDistributionStatus::Received->value)
                ->count(),
            'total_units_sent' => (int) $totalUnitsSent,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listDistributions(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = StockDistribution::query()
            ->with(['sourceStore', 'destinationStore', 'creator', 'confirmer'])
            ->withCount('items')
            ->withSum('items', 'quantity_sent')
            ->withSum('items', 'quantity_received');

        if (! empty($filters['source_store_id'])) {
            $query->where('source_store_id', (int) $filters['source_store_id']);
        }

        if (! empty($filters['destination_store_id'])) {
            $query->where('destination_store_id', (int) $filters['destination_store_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('reference_number', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        return $query
            ->orderByDesc('sent_at')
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
     * Create an inter-store distribution, atomically deducting stock from the source
     * store and placing the transfer in transit until confirmed on arrival.
     *
     * @param  array<string, mixed>  $data
     */
    public function createDistribution(array $data, User $actor): StockDistribution
    {
        return DB::transaction(function () use ($data, $actor): StockDistribution {
            $sourceStoreId = (int) $data['source_store_id'];
            $destinationStoreId = (int) $data['destination_store_id'];

            if ($sourceStoreId === $destinationStoreId) {
                throw new \DomainException('Source store and destination store must be different.');
            }

            $lockedInventories = [];
            foreach ($data['items'] as $itemData) {
                $variantId = (int) $itemData['product_variant_id'];
                $quantitySent = (int) $itemData['quantity_sent'];

                $inventory = Inventory::query()
                    ->where('product_variant_id', $variantId)
                    ->where('store_id', $sourceStoreId)
                    ->lockForUpdate()
                    ->first();

                $variant = ProductVariant::query()->find($variantId);
                $sku = $variant?->sku ?? "#{$variantId}";
                $available = $inventory?->quantity ?? 0;

                if ($inventory === null || $available < $quantitySent) {
                    throw new \DomainException(
                        "Insufficient stock for [{$sku}] at source store. Available: {$available}, requested: {$quantitySent}."
                    );
                }

                $lockedInventories[$variantId] = $inventory;
            }

            $sentAt = Carbon::parse((string) $data['sent_at']);
            $referenceNumber = $this->generateReferenceNumber($sentAt);
            $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null;

            $distribution = StockDistribution::create([
                'reference_number' => $referenceNumber,
                'source_store_id' => $sourceStoreId,
                'destination_store_id' => $destinationStoreId,
                'created_by' => $actor->id,
                'status' => StockDistributionStatus::InTransit,
                'sent_at' => $sentAt,
                'notes' => $notes,
            ]);

            foreach ($data['items'] as $itemData) {
                $variantId = (int) $itemData['product_variant_id'];
                $quantitySent = (int) $itemData['quantity_sent'];
                $itemNotes = isset($itemData['notes']) && trim((string) $itemData['notes']) !== ''
                    ? trim((string) $itemData['notes'])
                    : null;

                StockDistributionItem::create([
                    'stock_distribution_id' => $distribution->id,
                    'product_variant_id' => $variantId,
                    'quantity_sent' => $quantitySent,
                    'quantity_received' => null,
                    'notes' => $itemNotes,
                ]);

                $inventory = $lockedInventories[$variantId];
                $before = $inventory->quantity;
                $after = $before - $quantitySent;

                $inventory->quantity = $after;
                $inventory->save();

                StockMovement::create([
                    'store_id' => $sourceStoreId,
                    'product_variant_id' => $variantId,
                    'user_id' => $actor->id,
                    'movement_type' => StockMovementType::DistributionOut->value,
                    'quantity_before' => $before,
                    'quantity_change' => -$quantitySent,
                    'quantity_after' => $after,
                    'reference_type' => StockDistribution::class,
                    'reference_id' => $distribution->id,
                    'notes' => $itemNotes ?? $notes,
                    'occurred_at' => $sentAt,
                ]);
            }

            return $distribution->load([
                'sourceStore',
                'destinationStore',
                'creator',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    /**
     * Confirm receipt of an in-transit distribution at the destination store,
     * crediting destination inventory strictly by each item's received quantity.
     *
     * @param  array<string, mixed>  $data
     */
    public function confirmReceipt(StockDistribution $distribution, array $data, User $actor): StockDistribution
    {
        return DB::transaction(function () use ($distribution, $data, $actor): StockDistribution {
            /** @var StockDistribution $lockedDistribution */
            $lockedDistribution = StockDistribution::query()
                ->with('items.productVariant')
                ->lockForUpdate()
                ->findOrFail($distribution->id);

            if (! $lockedDistribution->isInTransit()) {
                throw new \DomainException('Only in-transit distributions can be confirmed.');
            }

            $receivedAt = ! empty($data['received_at'])
                ? Carbon::parse((string) $data['received_at'])
                : now();

            $submittedById = [];
            foreach ($data['items'] ?? [] as $submitted) {
                $submittedById[(int) $submitted['id']] = $submitted;
            }

            $resolvedItems = [];
            foreach ($lockedDistribution->items as $item) {
                $submitted = $submittedById[$item->id] ?? null;
                $quantityReceived = $submitted !== null
                    ? (int) $submitted['quantity_received']
                    : $item->quantity_sent;

                if ($quantityReceived < 0 || $quantityReceived > $item->quantity_sent) {
                    $sku = $item->productVariant?->sku ?? "#{$item->product_variant_id}";
                    throw new \DomainException(
                        "Received quantity for [{$sku}] must be between 0 and {$item->quantity_sent}."
                    );
                }

                $itemNote = $submitted !== null && isset($submitted['notes']) && trim((string) $submitted['notes']) !== ''
                    ? trim((string) $submitted['notes'])
                    : $item->notes;

                $resolvedItems[] = [
                    'item' => $item,
                    'quantity_received' => $quantityReceived,
                    'notes' => $itemNote,
                ];
            }

            $lockedDistribution->update([
                'status' => StockDistributionStatus::Received,
                'confirmed_by' => $actor->id,
                'received_at' => $receivedAt,
            ]);

            foreach ($resolvedItems as $entry) {
                /** @var StockDistributionItem $item */
                $item = $entry['item'];
                $quantityReceived = $entry['quantity_received'];
                $itemNote = $entry['notes'];

                $item->update([
                    'quantity_received' => $quantityReceived,
                    'notes' => $itemNote,
                ]);

                if ($quantityReceived <= 0) {
                    continue;
                }

                Inventory::firstOrCreate(
                    [
                        'product_variant_id' => $item->product_variant_id,
                        'store_id' => $lockedDistribution->destination_store_id,
                    ],
                    [
                        'quantity' => 0,
                        'minimum_stock' => 0,
                    ]
                );

                /** @var Inventory $destInventory */
                $destInventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->where('store_id', $lockedDistribution->destination_store_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $before = $destInventory->quantity;
                $after = $before + $quantityReceived;

                $destInventory->quantity = $after;
                $destInventory->save();

                StockMovement::create([
                    'store_id' => $lockedDistribution->destination_store_id,
                    'product_variant_id' => $item->product_variant_id,
                    'user_id' => $actor->id,
                    'movement_type' => StockMovementType::DistributionIn->value,
                    'quantity_before' => $before,
                    'quantity_change' => $quantityReceived,
                    'quantity_after' => $after,
                    'reference_type' => StockDistribution::class,
                    'reference_id' => $lockedDistribution->id,
                    'notes' => $itemNote ?? $lockedDistribution->notes,
                    'occurred_at' => $receivedAt,
                ]);
            }

            return $lockedDistribution->fresh([
                'sourceStore',
                'destinationStore',
                'creator',
                'confirmer',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    /**
     * Cancel an in-transit distribution and restore deducted stock back to the source store.
     */
    public function cancelDistribution(StockDistribution $distribution, User $actor): StockDistribution
    {
        return DB::transaction(function () use ($distribution, $actor): StockDistribution {
            /** @var StockDistribution $lockedDistribution */
            $lockedDistribution = StockDistribution::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($distribution->id);

            if (! $lockedDistribution->isInTransit()) {
                throw new \DomainException('Only in-transit distributions can be cancelled.');
            }

            $cancelledAt = now();

            $lockedDistribution->update([
                'status' => StockDistributionStatus::Cancelled,
            ]);

            foreach ($lockedDistribution->items as $item) {
                Inventory::firstOrCreate(
                    [
                        'product_variant_id' => $item->product_variant_id,
                        'store_id' => $lockedDistribution->source_store_id,
                    ],
                    [
                        'quantity' => 0,
                        'minimum_stock' => 0,
                    ]
                );

                /** @var Inventory $sourceInventory */
                $sourceInventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->where('store_id', $lockedDistribution->source_store_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $before = $sourceInventory->quantity;
                $after = $before + $item->quantity_sent;

                $sourceInventory->quantity = $after;
                $sourceInventory->save();

                StockMovement::create([
                    'store_id' => $lockedDistribution->source_store_id,
                    'product_variant_id' => $item->product_variant_id,
                    'user_id' => $actor->id,
                    'movement_type' => StockMovementType::DistributionCancel->value,
                    'quantity_before' => $before,
                    'quantity_change' => $item->quantity_sent,
                    'quantity_after' => $after,
                    'reference_type' => StockDistribution::class,
                    'reference_id' => $lockedDistribution->id,
                    'notes' => "Cancelled transfer {$lockedDistribution->reference_number}",
                    'occurred_at' => $cancelledAt,
                ]);
            }

            return $lockedDistribution->fresh([
                'sourceStore',
                'destinationStore',
                'creator',
                'confirmer',
                'items.productVariant.product.category',
                'items.productVariant.color',
                'items.productVariant.size',
            ]);
        });
    }

    private function generateReferenceNumber(Carbon $date): string
    {
        $prefix = sprintf('DST-%s-', $date->format('Ymd'));

        $latest = StockDistribution::query()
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
