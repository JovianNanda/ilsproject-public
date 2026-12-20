<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    /**
     * Gather real-time summary metrics directly from the database.
     *
     * @return array<string, int>
     */
    public function getSummaryMetrics(): array
    {
        $storeTotals = Inventory::query()
            ->join('stores', 'stores.id', '=', 'inventories.store_id')
            ->selectRaw('stores.code as store_code, COALESCE(SUM(inventories.quantity), 0) as total_quantity')
            ->groupBy('stores.code')
            ->pluck('total_quantity', 'store_code');

        return [
            'total_models' => Product::query()->count(),
            'total_variants' => ProductVariant::query()->count(),
            'barito_stock' => (int) ($storeTotals['BRT'] ?? 0),
            'kerobokan_stock' => (int) ($storeTotals['KRB'] ?? 0),
            'total_inventory_records' => Inventory::query()->count(),
            'total_movements' => StockMovement::query()->count(),
        ];
    }

    /**
     * Get per-store inventory record counts, in-stock/out-of-stock coverage, and total stock quantities.
     *
     * @return Collection<int, Store>
     */
    public function getStoreSummaries(): Collection
    {
        return Store::query()
            ->active()
            ->withCount([
                'inventories',
                'inventories as in_stock_count' => fn ($query) => $query->where('quantity', '>', 0),
                'inventories as out_of_stock_count' => fn ($query) => $query->where('quantity', 0),
            ])
            ->withSum('inventories', 'quantity')
            ->orderBy('id')
            ->get();
    }

    /**
     * Get product categories with counts of models, generated variants, and total stock pairs.
     *
     * @return Collection<int, ProductCategory>
     */
    public function getCategorySummaries(): Collection
    {
        return ProductCategory::query()
            ->withCount(['products', 'variants'])
            ->selectSub(
                Inventory::query()
                    ->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')
                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                    ->whereColumn('products.product_category_id', 'product_categories.id')
                    ->selectRaw('COALESCE(SUM(inventories.quantity), 0)'),
                'total_stock'
            )
            ->orderBy('id')
            ->get();
    }

    /**
     * Retrieve paginated inventory rows with optional store, category, and search filters.
     */
    public function getFilteredInventories(
        ?int $storeId = null,
        ?int $categoryId = null,
        ?string $search = null,
        int $perPage = 15
    ): LengthAwarePaginator {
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

        if ($storeId !== null) {
            $query->where('inventories.store_id', $storeId);
        }

        if ($categoryId !== null) {
            $query->where('products.product_category_id', $categoryId);
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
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

    /**
     * Fetch recent stock movements (empty until transactional workflows are added).
     *
     * @return Collection<int, StockMovement>
     */
    public function getRecentMovements(int $limit = 5): Collection
    {
        return StockMovement::query()
            ->with(['store', 'productVariant.product', 'productVariant.color', 'productVariant.size', 'user'])
            ->latest('occurred_at')
            ->limit($limit)
            ->get();
    }
}
