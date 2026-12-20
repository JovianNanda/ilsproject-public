<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\ProductVariant;
use App\Models\StockDistribution;
use App\Models\StockOpname;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_history_displays_all_movement_types_and_respects_role_reference_links(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        // 1. Receiving (+10 at Barito)
        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T08:00',
            'source_note' => 'Supplier batch alpha',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 10]],
        ]);

        // 2. Distribution (-4 Barito, +4 Kerobokan)
        $this->actingAs($employee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity_sent' => 4]],
        ]);
        $dist = StockDistribution::firstOrFail();
        $distItem = $dist->items()->firstOrFail();
        $kerobokanEmployee = User::where('email', 'kerobokan@ilsproject.local')->firstOrFail();
        $this->actingAs($kerobokanEmployee)->post(route('stock-distribution.confirm', $dist), [
            'received_at' => '2026-12-19T10:00',
            'items' => [['id' => $distItem->id, 'quantity_received' => 4]],
        ]);

        // 3. Opname (+1 at Barito: 6 -> 7)
        $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'items' => [['product_variant_id' => $variant->id, 'physical_quantity' => 7]],
        ]);
        $opname = StockOpname::firstOrFail();
        $this->actingAs($employee)->post(route('stock-opname.finalize', $opname));

        // 4. Adjustment (-2 at Barito: 7 -> 5)
        $this->actingAs($employee)->post(route('stock-adjustment.store'), [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'direction' => 'decrease',
            'quantity' => 2,
            'adjusted_at' => '2026-12-19T14:00',
            'reason' => 'Damaged sole written off',
        ]);

        // Employee sees clickable reference link to receiving batch
        $empResp = $this->actingAs($employee)->get(route('stock-history.index'));
        $empResp->assertOk()
            ->assertSee('Stock Receiving')
            ->assertSee('Distribution Out')
            ->assertSee('Distribution In')
            ->assertSee('Stock Opname')
            ->assertSee('Stock Adjustment')
            ->assertSee('RCV-20261219-0001')
            ->assertSee('href="'.route('stock-receiving.show', 1).'"', false);

        // Owner sees reference code as read-only text (no link to employee-only route)
        $ownerResp = $this->actingAs($owner)->get(route('stock-history.index'));
        $ownerResp->assertOk()
            ->assertSee('RCV-20261219-0001')
            ->assertDontSee('href="'.route('stock-receiving.show', 1).'"', false);

        // Filter by store + movement_type
        $this->actingAs($owner)
            ->get(route('stock-history.index', [
                'store_id' => $kerobokan->id,
                'movement_type' => StockMovementType::DistributionIn->value,
            ]))
            ->assertOk()
            ->assertSee('Distribution In')
            ->assertDontSee('Damaged sole written off');

        // Filter by search notes
        $this->actingAs($owner)
            ->get(route('stock-history.index', [
                'search' => 'Damaged sole',
            ]))
            ->assertOk()
            ->assertSee('Damaged sole written off')
            ->assertDontSee('Supplier batch alpha');
    }
}
