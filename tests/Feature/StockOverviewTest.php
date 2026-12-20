<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_employee_can_view_and_filter_stock_overview(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $heels = ProductCategory::where('slug', 'heels')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('stock-overview.index'))
            ->assertOk()
            ->assertSee('Inventory Stock Matrix')
            ->assertSee('770');

        $this->actingAs($employee)
            ->get(route('stock-overview.index', [
                'store_id' => $barito->id,
                'category_id' => $heels->id,
                'stock_state' => 'zero',
                'search' => 'GISE-SND-36',
            ]))
            ->assertOk()
            ->assertSee('GISE-SND-36')
            ->assertSee('Out of Stock');
    }

    public function test_employee_can_update_minimum_stock_threshold_while_owner_cannot(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $inventory = Inventory::firstOrFail();

        // Owner receives 403
        $this->actingAs($owner)
            ->patch(route('stock-overview.minimum-stock', $inventory), [
                'minimum_stock' => 10,
            ])
            ->assertForbidden();

        // Negative minimum_stock fails validation
        $this->actingAs($employee)
            ->from(route('stock-overview.index'))
            ->patch(route('stock-overview.minimum-stock', $inventory), [
                'minimum_stock' => -5,
            ])
            ->assertRedirect(route('stock-overview.index'))
            ->assertSessionHasErrors('minimum_stock');

        // Valid minimum_stock updates cleanly
        $this->actingAs($employee)
            ->from(route('stock-overview.index'))
            ->patch(route('stock-overview.minimum-stock', $inventory), [
                'minimum_stock' => 8,
            ])
            ->assertRedirect(route('stock-overview.index'));

        $this->assertSame(8, $inventory->refresh()->minimum_stock);
    }
}
