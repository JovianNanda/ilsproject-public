<?php

namespace Tests\Feature;

use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_real_seeded_metrics_and_inventory_rows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();

        $response = $this->actingAs($owner)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Total Product Models');
        $response->assertSee('21');
        $response->assertSee('Total Product Variants');
        $response->assertSee('385');
        $response->assertSee('Toko Barito');
        $response->assertSee('Jl. Tukad Barito Barat No. 22, Denpasar');
        $response->assertSee('Toko Kerobokan');
        $response->assertSee('Jl. Raya Canggu No. 123, Kerobokan');
        $response->assertSee('High Priority');
        $response->assertSee('Download PDF');
        $response->assertSee('No Stock Movements Yet');
    }

    public function test_dashboard_filters_by_store_category_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $heels = ProductCategory::where('slug', 'heels')->firstOrFail();

        $response = $this->actingAs($employee)->get(route('dashboard', [
            'store_id' => $barito->id,
            'category_id' => $heels->id,
            'search' => 'GISE-SND-36',
        ]));

        $response->assertOk();
        $response->assertSee('GISE-SND-36');
        $response->assertSee('Gisel');
        $response->assertSee('Sweet Nude');
        $response->assertDontSee('OLIV-COF-36');
    }
}
