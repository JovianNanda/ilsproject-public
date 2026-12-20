<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Database\Seeders\ColorSeeder;
use Database\Seeders\ProductCategorySeeder;
use Database\Seeders\SizeSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_product_generate_variants_and_initialize_zero_stock(): void
    {
        $this->seed([StoreSeeder::class, ProductCategorySeeder::class, ColorSeeder::class, SizeSeeder::class]);

        $employee = User::factory()->employee()->create();
        $category = ProductCategory::where('slug', 'sandal-flat')->firstOrFail();
        $coffee = Color::where('name', 'Coffee')->firstOrFail();
        $cream = Color::where('name', 'Cream')->firstOrFail();
        $size36 = Size::where('name', '36')->firstOrFail();
        $size37 = Size::where('name', '37')->firstOrFail();

        $storeResp = $this->actingAs($employee)->post(route('products.store'), [
            'product_category_id' => $category->id,
            'name' => 'Bianca',
            'code' => 'bian',
            'description' => 'New flat sandal model',
            'is_active' => '1',
        ]);

        $product = Product::where('code', 'BIAN')->firstOrFail();
        $storeResp->assertRedirect(route('products.show', $product));

        // Generate 2 colors x 2 sizes = 4 variants -> 8 store inventories (2 stores)
        $variantResp = $this->actingAs($employee)->post(route('products.variants.store', $product), [
            'color_ids' => [$coffee->id, $cream->id],
            'size_ids' => [$size36->id, $size37->id],
        ]);

        $variantResp->assertRedirect(route('products.show', $product));
        $this->assertSame(4, $product->variants()->count());
        $this->assertDatabaseHas('product_variants', ['sku' => 'BIAN-COF-36']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'BIAN-CRM-37']);
        $this->assertSame(8, Inventory::whereIn('product_variant_id', $product->variants()->pluck('id'))->count());
        $this->assertSame(0, (int) Inventory::sum('quantity'));

        // Re-running with overlapping selection skips duplicates cleanly without failing
        $this->actingAs($employee)->post(route('products.variants.store', $product), [
            'color_ids' => [$coffee->id],
            'size_ids' => [$size36->id, $size37->id],
        ])->assertRedirect(route('products.show', $product));

        $this->assertSame(4, $product->variants()->count());
    }

    public function test_employee_can_add_catalog_attributes(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)->post(route('catalog-attributes.categories.store'), [
            'name' => 'Wedges',
            'description' => 'Wedge sandals',
        ])->assertRedirect(route('catalog-attributes.index'));

        $this->actingAs($employee)->post(route('catalog-attributes.colors.store'), [
            'name' => 'Maroon',
            'code' => 'mrn',
            'hex_code' => '#800000',
        ])->assertRedirect(route('catalog-attributes.index'));

        $this->actingAs($employee)->post(route('catalog-attributes.sizes.store'), [
            'name' => '43',
            'sort_order' => 8,
        ])->assertRedirect(route('catalog-attributes.index'));

        $this->assertDatabaseHas('product_categories', ['name' => 'Wedges', 'slug' => 'wedges']);
        $this->assertDatabaseHas('colors', ['name' => 'Maroon', 'code' => 'MRN']);
        $this->assertDatabaseHas('sizes', ['name' => '43', 'sort_order' => 8]);
    }

    public function test_variant_deletion_is_allowed_at_zero_stock_and_blocked_when_stock_is_positive(): void
    {
        $this->seed([StoreSeeder::class, ProductCategorySeeder::class, ColorSeeder::class, SizeSeeder::class]);

        $employee = User::factory()->employee()->create();
        $category = ProductCategory::firstOrFail();
        $color = Color::firstOrFail();
        $size36 = Size::where('name', '36')->firstOrFail();
        $size37 = Size::where('name', '37')->firstOrFail();

        $product = Product::create([
            'product_category_id' => $category->id,
            'name' => 'TestModel',
            'code' => 'TMOD',
            'is_active' => true,
        ]);

        $this->actingAs($employee)->post(route('products.variants.store', $product), [
            'color_ids' => [$color->id],
            'size_ids' => [$size36->id, $size37->id],
        ]);

        $variant36 = ProductVariant::where('sku', "TMOD-{$color->code}-36")->firstOrFail();
        $variant37 = ProductVariant::where('sku', "TMOD-{$color->code}-37")->firstOrFail();

        // Zero stock variant can be deleted cleanly
        $this->actingAs($employee)
            ->delete(route('variants.destroy', $variant36))
            ->assertRedirect(route('products.show', $product));
        $this->assertDatabaseMissing('product_variants', ['id' => $variant36->id]);

        // Positive stock variant cannot be deleted
        $variant37->inventories()->first()->update(['quantity' => 5]);
        $this->actingAs($employee)
            ->delete(route('variants.destroy', $variant37))
            ->assertSessionHasErrors('variant');
        $this->assertDatabaseHas('product_variants', ['id' => $variant37->id]);
    }

    public function test_owner_is_forbidden_from_catalog_management_routes(): void
    {
        $this->seed([ProductCategorySeeder::class]);
        $owner = User::factory()->owner()->create();
        $product = Product::create([
            'product_category_id' => ProductCategory::first()->id,
            'name' => 'Oliv',
            'code' => 'OLIV',
            'is_active' => true,
        ]);

        $this->actingAs($owner)->get(route('products.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('products.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('products.store'), [])->assertForbidden();
        $this->actingAs($owner)->get(route('products.show', $product))->assertForbidden();
        $this->actingAs($owner)->delete(route('products.destroy', $product))->assertForbidden();
        $this->actingAs($owner)->get(route('catalog-attributes.index'))->assertForbidden();
    }

    public function test_product_deletion_is_allowed_at_zero_stock_and_blocked_when_stock_is_positive(): void
    {
        $this->seed([StoreSeeder::class, ProductCategorySeeder::class, ColorSeeder::class, SizeSeeder::class]);

        $employee = User::factory()->employee()->create();
        $category = ProductCategory::firstOrFail();
        $color = Color::firstOrFail();
        $size = Size::where('name', '36')->firstOrFail();

        $emptyProduct = Product::create([
            'product_category_id' => $category->id,
            'name' => 'DeletableModel',
            'code' => 'DELM',
            'is_active' => true,
        ]);

        $this->actingAs($employee)->post(route('products.variants.store', $emptyProduct), [
            'color_ids' => [$color->id],
            'size_ids' => [$size->id],
        ]);

        $this->actingAs($employee)
            ->delete(route('products.destroy', $emptyProduct))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseMissing('products', ['id' => $emptyProduct->id]);
        $this->assertDatabaseMissing('product_variants', ['product_id' => $emptyProduct->id]);

        $stockedProduct = Product::create([
            'product_category_id' => $category->id,
            'name' => 'StockedModel',
            'code' => 'STKM',
            'is_active' => true,
        ]);

        $this->actingAs($employee)->post(route('products.variants.store', $stockedProduct), [
            'color_ids' => [$color->id],
            'size_ids' => [$size->id],
        ]);

        $variant = ProductVariant::where('product_id', $stockedProduct->id)->firstOrFail();
        $variant->inventories()->first()->update(['quantity' => 3]);

        $this->actingAs($employee)
            ->delete(route('products.destroy', $stockedProduct))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $stockedProduct->id]);
    }
}
