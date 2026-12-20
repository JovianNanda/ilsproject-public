<?php

namespace App\Services;

use App\Models\Color;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductCatalogService
{
    public function listProducts(
        ?int $categoryId = null,
        ?string $search = null,
        ?string $status = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Product::query()
            ->with('category')
            ->withCount('variants')
            ->selectSub(
                Inventory::query()
                    ->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')
                    ->whereColumn('product_variants.product_id', 'products.id')
                    ->selectRaw('COALESCE(SUM(inventories.quantity), 0)'),
                'total_stock'
            );

        if ($categoryId !== null) {
            $query->where('product_category_id', $categoryId);
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term);
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query
            ->orderBy('product_category_id')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProduct(array $data): Product
    {
        return Product::create([
            'product_category_id' => (int) $data['product_category_id'],
            'name' => trim((string) $data['name']),
            'code' => strtoupper(trim((string) $data['code'])),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(Product $product, array $data): Product
    {
        $product->update([
            'product_category_id' => (int) $data['product_category_id'],
            'name' => trim((string) $data['name']),
            'code' => strtoupper(trim((string) $data['code'])),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return $product->refresh();
    }

    public function toggleProductStatus(Product $product): Product
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return $product->refresh();
    }

    public function deleteProduct(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $variantIds = $product->variants()->pluck('id');

            if ($variantIds->isNotEmpty()) {
                $hasStock = Inventory::query()
                    ->whereIn('product_variant_id', $variantIds)
                    ->where('quantity', '>', 0)
                    ->exists();

                if ($hasStock) {
                    throw new \DomainException(__('ui.messages.product_delete_has_stock'));
                }

                $isReferenced = DB::table('stock_movements')->whereIn('product_variant_id', $variantIds)->exists()
                    || DB::table('stock_receiving_items')->whereIn('product_variant_id', $variantIds)->exists()
                    || DB::table('stock_distribution_items')->whereIn('product_variant_id', $variantIds)->exists()
                    || DB::table('stock_opname_items')->whereIn('product_variant_id', $variantIds)->exists()
                    || DB::table('stock_adjustments')->whereIn('product_variant_id', $variantIds)->exists();

                if ($isReferenced) {
                    throw new \DomainException(__('ui.messages.product_delete_referenced'));
                }

                Inventory::query()->whereIn('product_variant_id', $variantIds)->delete();
                ProductVariant::query()->whereIn('id', $variantIds)->delete();
            }

            $product->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function getProductDetail(Product $product): array
    {
        $product->load('category');

        $variants = ProductVariant::query()
            ->select('product_variants.*')
            ->join('colors', 'colors.id', '=', 'product_variants.color_id')
            ->join('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->where('product_variants.product_id', $product->id)
            ->with(['color', 'size', 'inventories.store'])
            ->orderBy('colors.name')
            ->orderBy('sizes.sort_order')
            ->get();

        return [
            'product' => $product,
            'variants' => $variants,
            'colors' => Color::query()->orderBy('name')->get(),
            'sizes' => Size::query()->ordered()->get(),
            'stores' => Store::query()->active()->orderBy('id')->get(),
        ];
    }

    /**
     * Generate valid Color x Size variants for a product and initialize zero-quantity
     * inventory rows across all active stores.
     *
     * @param  array<int, int|string>  $colorIds
     * @param  array<int, int|string>  $sizeIds
     * @return array{created: int, skipped: int}
     */
    public function generateVariants(Product $product, array $colorIds, array $sizeIds): array
    {
        $colors = Color::query()->whereIn('id', $colorIds)->orderBy('name')->get();
        $sizes = Size::query()->whereIn('id', $sizeIds)->ordered()->get();
        $stores = Store::query()->active()->orderBy('id')->get();

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($product, $colors, $sizes, $stores, &$created, &$skipped): void {
            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    $exists = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->where('color_id', $color->id)
                        ->where('size_id', $size->id)
                        ->exists();

                    if ($exists) {
                        $skipped++;

                        continue;
                    }

                    $sku = $this->generateUniqueSku($product->code, $color->code, $size->name);

                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'color_id' => $color->id,
                        'size_id' => $size->id,
                        'sku' => $sku,
                        'is_active' => true,
                    ]);

                    foreach ($stores as $store) {
                        Inventory::firstOrCreate(
                            [
                                'product_variant_id' => $variant->id,
                                'store_id' => $store->id,
                            ],
                            [
                                'quantity' => 0,
                                'minimum_stock' => 0,
                            ]
                        );
                    }

                    $created++;
                }
            }
        });

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    public function toggleVariantStatus(ProductVariant $variant): ProductVariant
    {
        $variant->update([
            'is_active' => ! $variant->is_active,
        ]);

        return $variant->refresh();
    }

    public function deleteVariant(ProductVariant $variant): void
    {
        DB::transaction(function () use ($variant): void {
            $hasStock = $variant->inventories()->where('quantity', '>', 0)->exists();
            if ($hasStock) {
                throw new \DomainException('Cannot delete a variant that still has stock greater than zero.');
            }

            $isReferenced = $variant->stockMovements()->exists()
                || DB::table('stock_receiving_items')->where('product_variant_id', $variant->id)->exists()
                || DB::table('stock_distribution_items')->where('product_variant_id', $variant->id)->exists()
                || DB::table('stock_opname_items')->where('product_variant_id', $variant->id)->exists()
                || DB::table('stock_adjustments')->where('product_variant_id', $variant->id)->exists();

            if ($isReferenced) {
                throw new \DomainException('Cannot delete a variant referenced by historical inventory transactions.');
            }

            $variant->inventories()->delete();
            $variant->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): ProductCategory
    {
        $name = trim((string) $data['name']);
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        while (ProductCategory::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return ProductCategory::create([
            'name' => $name,
            'slug' => $slug,
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createColor(array $data): Color
    {
        return Color::create([
            'name' => trim((string) $data['name']),
            'code' => strtoupper(trim((string) $data['code'])),
            'hex_code' => ! empty($data['hex_code']) ? strtoupper((string) $data['hex_code']) : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSize(array $data): Size
    {
        $sortOrder = isset($data['sort_order'])
            ? (int) $data['sort_order']
            : ((int) Size::query()->max('sort_order')) + 1;

        return Size::create([
            'name' => trim((string) $data['name']),
            'sort_order' => $sortOrder,
        ]);
    }

    private function generateUniqueSku(string $productCode, string $colorCode, string $sizeName): string
    {
        $baseSku = strtoupper("{$productCode}-{$colorCode}-{$sizeName}");
        $sku = $baseSku;
        $suffix = 2;

        while (ProductVariant::query()->where('sku', $sku)->exists()) {
            $sku = "{$baseSku}-{$suffix}";
            $suffix++;
        }

        return $sku;
    }
}
