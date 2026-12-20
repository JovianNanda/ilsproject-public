<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockDistribution;
use App\Models\StockOpname;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreScopedAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_employee_cannot_modify_stock_at_other_store(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baritoEmployee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $kerobokanEmployee = User::where('email', 'kerobokan@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $kerobokanInventory = Inventory::where('store_id', $kerobokan->id)
            ->where('product_variant_id', $variant->id)
            ->firstOrFail();
        $kerobokanInventory->update(['quantity' => 10]);

        // 1. Minimum stock at Kerobokan
        $this->actingAs($baritoEmployee)
            ->patch(route('stock-overview.minimum-stock', $kerobokanInventory), ['minimum_stock' => 5])
            ->assertForbidden();

        // 2. Stock receiving at Kerobokan
        $this->actingAs($baritoEmployee)
            ->post(route('stock-receiving.store'), [
                'store_id' => $kerobokan->id,
                'received_at' => '2026-12-19T09:00',
                'items' => [['product_variant_id' => $variant->id, 'quantity' => 3]],
            ])
            ->assertForbidden();

        // 3. Distribution dispatched from Kerobokan
        $this->actingAs($baritoEmployee)
            ->post(route('stock-distribution.store'), [
                'source_store_id' => $kerobokan->id,
                'destination_store_id' => $barito->id,
                'sent_at' => '2026-12-19T09:30',
                'items' => [['product_variant_id' => $variant->id, 'quantity_sent' => 2]],
            ])
            ->assertForbidden();

        // 4. Barito dispatches to Kerobokan -> Barito cannot confirm receipt (must be Kerobokan staff)
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->update(['quantity' => 8]);
        $this->actingAs($baritoEmployee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T10:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity_sent' => 3]],
        ])->assertRedirect();

        $fromBarito = StockDistribution::firstOrFail();
        $fromBaritoItem = $fromBarito->items()->firstOrFail();

        $this->actingAs($baritoEmployee)
            ->post(route('stock-distribution.confirm', $fromBarito), [
                'items' => [['id' => $fromBaritoItem->id, 'quantity_received' => 3]],
            ])
            ->assertForbidden();

        // Kerobokan cannot cancel a transfer dispatched by Barito
        $this->actingAs($kerobokanEmployee)
            ->post(route('stock-distribution.cancel', $fromBarito))
            ->assertForbidden();

        // 5. Stock opname at Kerobokan (create, count sheet, finalize, cancel)
        $this->actingAs($baritoEmployee)
            ->post(route('stock-opname.store'), [
                'store_id' => $kerobokan->id,
                'opname_date' => '2026-12-19',
                'items' => [['product_variant_id' => $variant->id, 'physical_quantity' => 9]],
            ])
            ->assertForbidden();

        $this->actingAs($baritoEmployee)
            ->get(route('stock-opname.count-sheet', ['store_id' => $kerobokan->id]))
            ->assertForbidden();

        $this->actingAs($kerobokanEmployee)->post(route('stock-opname.store'), [
            'store_id' => $kerobokan->id,
            'opname_date' => '2026-12-19',
            'items' => [['product_variant_id' => $variant->id, 'physical_quantity' => 9]],
        ])->assertRedirect();
        $krbOpname = StockOpname::firstOrFail();

        $this->actingAs($baritoEmployee)->post(route('stock-opname.finalize', $krbOpname))->assertForbidden();
        $this->actingAs($baritoEmployee)->post(route('stock-opname.cancel', $krbOpname))->assertForbidden();

        // 6. Stock adjustment at Kerobokan
        $this->actingAs($baritoEmployee)
            ->post(route('stock-adjustment.store'), [
                'store_id' => $kerobokan->id,
                'product_variant_id' => $variant->id,
                'direction' => 'increase',
                'quantity' => 2,
                'adjusted_at' => '2026-12-19T12:00',
                'reason' => 'Unauthorized cross-store adjustment',
            ])
            ->assertForbidden();
    }

    public function test_branch_employee_retains_read_only_monitoring_access_to_other_store(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baritoEmployee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();

        $this->actingAs($baritoEmployee)->get(route('dashboard', ['store_id' => $kerobokan->id]))->assertOk();
        $this->actingAs($baritoEmployee)->get(route('stock-overview.index', ['store_id' => $kerobokan->id]))->assertOk();
        $this->actingAs($baritoEmployee)->get(route('restock-priority.index', ['store_id' => $kerobokan->id]))->assertOk();
        $this->actingAs($baritoEmployee)->get(route('stock-history.index', ['store_id' => $kerobokan->id]))->assertOk();
        $this->actingAs($baritoEmployee)->get(route('reports.index', ['store_id' => $kerobokan->id]))->assertOk();
    }

    public function test_multi_store_supervisor_can_operate_both_stores(): void
    {
        $this->seed(DatabaseSeeder::class);
        $supervisor = User::factory()->employee()->create([
            'name' => 'Supervisor Pusat',
            'store_id' => null,
        ]);
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $baritoInventory = Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->firstOrFail();
        $kerobokanInventory = Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variant->id)->firstOrFail();

        // Can update minimum stock at both stores
        $this->actingAs($supervisor)->patch(route('stock-overview.minimum-stock', $baritoInventory), ['minimum_stock' => 4])->assertRedirect();
        $this->actingAs($supervisor)->patch(route('stock-overview.minimum-stock', $kerobokanInventory), ['minimum_stock' => 6])->assertRedirect();

        // Can receive stock at both stores
        $this->actingAs($supervisor)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T08:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 10]],
        ])->assertRedirect();

        $this->actingAs($supervisor)->post(route('stock-receiving.store'), [
            'store_id' => $kerobokan->id,
            'received_at' => '2026-12-19T08:30',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 5]],
        ])->assertRedirect();

        // Can dispatch from Barito and confirm receipt at Kerobokan
        $this->actingAs($supervisor)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity_sent' => 4]],
        ])->assertRedirect();

        $dist = StockDistribution::firstOrFail();
        $item = $dist->items()->firstOrFail();

        $this->actingAs($supervisor)->post(route('stock-distribution.confirm', $dist), [
            'items' => [['id' => $item->id, 'quantity_received' => 4]],
        ])->assertRedirect();

        // Can adjust stock and print count sheets for both stores
        $this->actingAs($supervisor)->post(route('stock-adjustment.store'), [
            'store_id' => $kerobokan->id,
            'product_variant_id' => $variant->id,
            'direction' => 'decrease',
            'quantity' => 1,
            'adjusted_at' => '2026-12-19T12:00',
            'reason' => 'Supervisor correction',
        ])->assertRedirect();

        $this->actingAs($supervisor)->get(route('stock-opname.count-sheet', ['store_id' => $barito->id]))->assertOk();
        $this->actingAs($supervisor)->get(route('stock-opname.count-sheet', ['store_id' => $kerobokan->id]))->assertOk();

        $this->assertSame(6, $baritoInventory->refresh()->quantity);
        $this->assertSame(8, $kerobokanInventory->refresh()->quantity);
    }
}
