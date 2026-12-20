<?php

namespace App\Services;

use App\Models\Inventory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StockOverviewService
{
    /**
     * @return array<string, int>
     */
    public function getOverviewStats(?int $storeId = null): array
    {
        $base = Inventory::query();

        if ($storeId !== null) {
            $base->where('store_id', $storeId);
        }

        return [
            'tracked_rows' => (clone $base)->count(),
            'total_units' => (int) (clone $base)->sum('quantity'),
            'out_of_stock' => (clone $base)->where('quantity', 0)->count(),
            'low_stock' => (clone $base)
                ->where('minimum_stock', '>', 0)
                ->whereColumn('quantity', '<=', 'minimum_stock')
                ->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getFilteredStock(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Inventory::query()
            ->select('inventories.*')
            ->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('colors', 'colors.id', '=', 'product_variants.color_id')
            ->join('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->with([
                'store',
                'productVariant.product.category',
                'productVariant.color',
                'productVariant.size',
            ]);

        if (! empty($filters['store_id'])) {
            $query->where('inventories.store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('products.product_category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['product_id'])) {
            $query->where('products.id', (int) $filters['product_id']);
        }

        if (! empty($filters['color_id'])) {
            $query->where('product_variants.color_id', (int) $filters['color_id']);
        }

        if (! empty($filters['size_id'])) {
            $query->where('product_variants.size_id', (int) $filters['size_id']);
        }

        $stockState = $filters['stock_state'] ?? 'all';
        if ($stockState === 'zero') {
            $query->where('inventories.quantity', 0);
        } elseif ($stockState === 'low') {
            $query->where('inventories.minimum_stock', '>', 0)
                ->whereColumn('inventories.quantity', '<=', 'inventories.minimum_stock');
        } elseif ($stockState === 'available') {
            $query->where('inventories.quantity', '>', 0);
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('product_variants.sku', 'like', $term)
                    ->orWhere('products.name', 'like', $term)
                    ->orWhere('colors.name', 'like', $term)
                    ->orWhere('sizes.name', 'like', $term);
            });
        }

        return $query
            ->orderBy('products.product_category_id')
            ->orderBy('products.name')
            ->orderBy('colors.name')
            ->orderBy('sizes.sort_order')
            ->orderBy('inventories.store_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function updateMinimumStock(Inventory $inventory, int $minimumStock): Inventory
    {
        $inventory->update([
            'minimum_stock' => $minimumStock,
        ]);

        return $inventory->refresh();
    }
}
