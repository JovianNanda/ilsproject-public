<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_core_and_prepared_tables_exist(): void
    {
        $expectedTables = [
            'users',
            'stores',
            'product_categories',
            'products',
            'colors',
            'sizes',
            'product_variants',
            'inventories',
            'stock_receivings',
            'stock_receiving_items',
            'stock_distributions',
            'stock_distribution_items',
            'stock_opnames',
            'stock_opname_items',
            'stock_adjustments',
            'stock_movements',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_seeders_populate_exact_catalog_and_zero_inventories(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, Store::count());
        $this->assertSame(3, User::count());
        $this->assertSame(3, ProductCategory::count());
        $this->assertSame(21, Product::count());
        $this->assertSame(10, Color::count());
        $this->assertSame(7, Size::count());
        $this->assertSame(385, ProductVariant::count());
        $this->assertSame(770, Inventory::count());

        // Giya appeared twice in original notes and must be seeded once under Sandal 2cm.
        $this->assertSame(1, Product::where('name', 'Giya')->count());

        // All initial inventory quantities must be zero.
        $this->assertSame(0, (int) Inventory::sum('quantity'));
    }

    public function test_seeders_are_idempotent_when_run_multiple_times(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, Store::count());
        $this->assertSame(3, User::count());
        $this->assertSame(21, Product::count());
        $this->assertSame(385, ProductVariant::count());
        $this->assertSame(770, Inventory::count());
    }

    public function test_only_valid_product_color_combinations_are_generated(): void
    {
        $this->seed(DatabaseSeeder::class);

        $oliv = Product::where('name', 'Oliv')->firstOrFail();
        $olivColors = $oliv->variants()->with('color')->get()->pluck('color.name')->unique()->sort()->values()->all();
        $this->assertSame(['Black', 'Coffee', 'Cream'], $olivColors);
        $this->assertSame(21, $oliv->variants()->count());

        $medy = Product::where('name', 'Medy')->firstOrFail();
        $medyColors = $medy->variants()->with('color')->get()->pluck('color.name')->unique()->sort()->values()->all();
        $this->assertSame(['Caramel', 'Stone'], $medyColors);
        $this->assertSame(14, $medy->variants()->count());

        $gisel = Product::where('name', 'Gisel')->firstOrFail();
        $giselColors = $gisel->variants()->with('color')->get()->pluck('color.name')->unique()->sort()->values()->all();
        $this->assertSame(['Black', 'Sweet Nude', 'White'], $giselColors);
    }

    public function test_unique_constraints_and_negative_stock_guard_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $variant = ProductVariant::firstOrFail();
        $store = Store::firstOrFail();

        // Duplicate product + color + size must fail at DB level.
        $this->expectException(QueryException::class);
        ProductVariant::create([
            'product_id' => $variant->product_id,
            'color_id' => $variant->color_id,
            'size_id' => $variant->size_id,
            'sku' => 'DUPLICATE-TEST-SKU',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_inventory_record_for_same_variant_and_store_is_prevented(): void
    {
        $this->seed(DatabaseSeeder::class);

        $inventory = Inventory::firstOrFail();

        $this->expectException(QueryException::class);
        Inventory::create([
            'product_variant_id' => $inventory->product_variant_id,
            'store_id' => $inventory->store_id,
            'quantity' => 0,
            'minimum_stock' => 0,
        ]);
    }

    public function test_inventory_cannot_save_negative_quantity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $inventory = Inventory::firstOrFail();
        $inventory->quantity = -1;

        $this->expectException(\InvalidArgumentException::class);
        $inventory->save();
    }

    public function test_eloquent_relationships_resolve_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $variant = ProductVariant::with(['product.category', 'color', 'size', 'inventories.store'])
            ->where('sku', 'OLIV-COF-36')
            ->firstOrFail();

        $this->assertSame('Oliv', $variant->product->name);
        $this->assertSame('Sandal Flat', $variant->product->category->name);
        $this->assertSame('Coffee', $variant->color->name);
        $this->assertSame('36', $variant->size->name);
        $this->assertSame('Oliv — Coffee / 36', $variant->display_name);
        $this->assertCount(2, $variant->inventories);
    }
}
