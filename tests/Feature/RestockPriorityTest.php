<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestockPriorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_seeded_database_shows_zero_stock_variants_as_high_priority(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('restock-priority.index'))
            ->assertOk()
            ->assertSee('High Priority')
            ->assertSee('770');

        $this->actingAs($employee)
            ->get(route('restock-priority.index'))
            ->assertOk()
            ->assertSee('Set Minimums')
            ->assertSee('Record Receiving');
    }

    public function test_prioritizes_zero_one_two_and_custom_minimum_and_excludes_healthy_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();

        // Set all inventory rows healthy first so ordering assertions are unambiguous.
        Inventory::query()->update(['quantity' => 10, 'minimum_stock' => 0]);

        $high = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();
        $medium = ProductVariant::where('sku', 'GISE-SND-38')->firstOrFail();
        $lowTwo = ProductVariant::where('sku', 'BECC-BLK-37')->firstOrFail();
        $lowCustomMin = ProductVariant::where('sku', 'DONN-BLK-39')->firstOrFail();
        $healthy = ProductVariant::where('sku', 'HIRA-BLK-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $high->id)
            ->update(['quantity' => 0, 'minimum_stock' => 0]);
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $medium->id)
            ->update(['quantity' => 1, 'minimum_stock' => 0]);
        Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $lowTwo->id)
            ->update(['quantity' => 2, 'minimum_stock' => 0]);
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $lowCustomMin->id)
            ->update(['quantity' => 5, 'minimum_stock' => 8]);
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $healthy->id)
            ->update(['quantity' => 15, 'minimum_stock' => 8]);

        $response = $this->actingAs($owner)->get(route('restock-priority.index'));
        $response->assertOk();
        $response->assertSeeInOrder(['OLIV-COF-36', 'GISE-SND-38', 'BECC-BLK-37', 'DONN-BLK-39']);
        $response->assertSee('High Priority');
        $response->assertSee('Medium Priority');
        $response->assertSee('Low Priority');
        $response->assertDontSee('HIRA-BLK-36');

        // Dashboard reflects live urgent restock rows and includes direct PDF download link
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('4 Urgent')
            ->assertSee('OLIV-COF-36')
            ->assertSee('Download PDF')
            ->assertSee('report_type=restock_priority', false);
    }

    public function test_filters_by_store_category_priority_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $heels = ProductCategory::where('slug', 'heels')->firstOrFail();

        Inventory::query()->update(['quantity' => 10, 'minimum_stock' => 0]);

        $gisel = ProductVariant::where('sku', 'GISE-SND-38')->firstOrFail();
        $oliv = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $gisel->id)
            ->update(['quantity' => 0, 'minimum_stock' => 0]);
        Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $oliv->id)
            ->update(['quantity' => 1, 'minimum_stock' => 0]);

        $this->actingAs($owner)
            ->get(route('restock-priority.index', [
                'store_id' => $barito->id,
                'category_id' => $heels->id,
                'priority' => 'high',
                'search' => 'GISE',
            ]))
            ->assertOk()
            ->assertSee('GISE-SND-38')
            ->assertDontSee('OLIV-COF-36');
    }
}
