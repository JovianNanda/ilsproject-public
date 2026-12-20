<?php

namespace App\Services;

use App\Enums\StockAdjustmentStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockAdjustmentService
{
    /**
     * @return array{total_adjustments: int, units_added: int, units_reduced: int, adjustments_this_month: int}
     */
    public function getSummaryStats(?int $storeId = null): array
    {
        $base = StockAdjustment::query();

        if ($storeId !== null) {
            $base->where('store_id', $storeId);
        }

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        return [
            'total_adjustments' => (clone $base)->count(),
            'units_added' => (int) (clone $base)->where('quantity_change', '>', 0)->sum('quantity_change'),
            'units_reduced' => (int) abs((int) (clone $base)->where('quantity_change', '<', 0)->sum('quantity_change')),
            'adjustments_this_month' => (clone $base)->whereBetween('adjusted_at', [$monthStart, $monthEnd])->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdjustments(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = StockAdjustment::query()
            ->select('stock_adjustments.*')
            ->join('product_variants', 'product_variants.id', '=', 'stock_adjustments.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->with([
                'store',
                'adjuster',
                'productVariant.product.category',
                'productVariant.color',
                'productVariant.size',
            ]);

        if (! empty($filters['store_id'])) {
            $query->where('stock_adjustments.store_id', (int) $filters['store_id']);
        }

        $direction = $filters['direction'] ?? 'all';
        if ($direction === 'increase') {
            $query->where('stock_adjustments.quantity_change', '>', 0);
        } elseif ($direction === 'decrease') {
            $query->where('stock_adjustments.quantity_change', '<', 0);
        }

        if (! empty($filters['date_from'])) {
            $query->where('stock_adjustments.adjusted_at', '>=', Carbon::parse((string) $filters['date_from'])->startOfDay());
        }

        if (! empty($filters['date_to'])) {
            $query->where('stock_adjustments.adjusted_at', '<=', Carbon::parse((string) $filters['date_to'])->endOfDay());
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('stock_adjustments.reference_number', 'like', $term)
                    ->orWhere('stock_adjustments.reason', 'like', $term)
                    ->orWhere('product_variants.sku', 'like', $term)
                    ->orWhere('products.name', 'like', $term);
            });
        }

        return $query
            ->orderByDesc('stock_adjustments.adjusted_at')
            ->orderByDesc('stock_adjustments.id')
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
     * Apply a documented manual inventory correction atomically without ever
     * allowing stock quantity to drop below zero.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordAdjustment(array $data, User $actor): StockAdjustment
    {
        return DB::transaction(function () use ($data, $actor): StockAdjustment {
            $storeId = (int) $data['store_id'];
            $variantId = (int) $data['product_variant_id'];
            $direction = (string) $data['direction'];
            $quantity = (int) $data['quantity'];
            $quantityChange = $direction === 'decrease' ? -$quantity : $quantity;
            $adjustedAt = Carbon::parse((string) $data['adjusted_at']);
            $reason = trim((string) $data['reason']);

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
            $after = $before + $quantityChange;

            if ($after < 0) {
                $variant = ProductVariant::query()->find($variantId);
                $sku = $variant?->sku ?? "#{$variantId}";

                throw new \DomainException(
                    "Cannot reduce stock below zero for [{$sku}]. Current stock: {$before}, requested reduction: {$quantity}."
                );
            }

            $referenceNumber = $this->generateReferenceNumber($adjustedAt);

            $inventory->quantity = $after;
            $inventory->save();

            $adjustment = StockAdjustment::create([
                'reference_number' => $referenceNumber,
                'store_id' => $storeId,
                'product_variant_id' => $variantId,
                'adjusted_by' => $actor->id,
                'quantity_before' => $before,
                'quantity_change' => $quantityChange,
                'quantity_after' => $after,
                'reason' => $reason,
                'status' => StockAdjustmentStatus::Completed,
                'adjusted_at' => $adjustedAt,
            ]);

            StockMovement::create([
                'store_id' => $storeId,
                'product_variant_id' => $variantId,
                'user_id' => $actor->id,
                'movement_type' => StockMovementType::Adjustment->value,
                'quantity_before' => $before,
                'quantity_change' => $quantityChange,
                'quantity_after' => $after,
                'reference_type' => StockAdjustment::class,
                'reference_id' => $adjustment->id,
                'notes' => $reason,
                'occurred_at' => $adjustedAt,
            ]);

            return $adjustment->load([
                'store',
                'adjuster',
                'productVariant.product.category',
                'productVariant.color',
                'productVariant.size',
            ]);
        });
    }

    private function generateReferenceNumber(Carbon $date): string
    {
        $prefix = sprintf('ADJ-%s-', $date->format('Ymd'));

        $latest = StockAdjustment::query()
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
