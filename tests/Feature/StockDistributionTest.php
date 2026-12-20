<?php

namespace Tests\Feature;

use App\Enums\StockDistributionStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockDistribution;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_distribution_and_confirm_full_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baritoEmployee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $kerobokanEmployee = User::where('email', 'kerobokan@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($baritoEmployee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T08:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 10],
            ],
        ]);

        $createResponse = $this->actingAs($baritoEmployee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:30',
            'notes' => 'Transfer to Kerobokan display',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity_sent' => 6, 'notes' => 'Main stock'],
            ],
        ]);

        $distribution = StockDistribution::firstOrFail();
        $createResponse->assertRedirect(route('stock-distribution.show', $distribution));

        $this->assertSame('DST-20261219-0001', $distribution->reference_number);
        $this->assertSame(StockDistributionStatus::InTransit, $distribution->status);
        $this->assertSame(4, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(0, Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variant->id)->value('quantity'));

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'movement_type' => StockMovementType::DistributionOut->value,
            'quantity_before' => 10,
            'quantity_change' => -6,
            'quantity_after' => 4,
            'reference_type' => StockDistribution::class,
            'reference_id' => $distribution->id,
        ]);

        $item = $distribution->items()->firstOrFail();

        $confirmResponse = $this->actingAs($kerobokanEmployee)->post(route('stock-distribution.confirm', $distribution), [
            'received_at' => '2026-12-19T13:00',
            'items' => [
                ['id' => $item->id, 'quantity_received' => 6, 'notes' => 'Arrived in full'],
            ],
        ]);

        $confirmResponse->assertRedirect(route('stock-distribution.show', $distribution));

        $distribution->refresh();
        $this->assertSame(StockDistributionStatus::Received, $distribution->status);
        $this->assertSame($kerobokanEmployee->id, $distribution->confirmed_by);
        $this->assertNotNull($distribution->received_at);
        $this->assertSame(4, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(6, Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variant->id)->value('quantity'));

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $kerobokan->id,
            'product_variant_id' => $variant->id,
            'user_id' => $kerobokanEmployee->id,
            'movement_type' => StockMovementType::DistributionIn->value,
            'quantity_before' => 0,
            'quantity_change' => 6,
            'quantity_after' => 6,
            'reference_type' => StockDistribution::class,
            'reference_id' => $distribution->id,
        ]);
    }

    public function test_partial_receipt_only_increments_destination_by_received_quantity(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baritoEmployee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $kerobokanEmployee = User::where('email', 'kerobokan@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)
            ->where('product_variant_id', $variant->id)
            ->update(['quantity' => 10]);

        $this->actingAs($baritoEmployee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity_sent' => 5],
            ],
        ]);

        $distribution = StockDistribution::firstOrFail();
        $item = $distribution->items()->firstOrFail();

        $this->actingAs($kerobokanEmployee)->post(route('stock-distribution.confirm', $distribution), [
            'received_at' => '2026-12-19T12:00',
            'items' => [
                ['id' => $item->id, 'quantity_received' => 4, 'notes' => '1 pair damaged in transit'],
            ],
        ])->assertRedirect(route('stock-distribution.show', $distribution));

        $this->assertSame(5, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(4, Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(4, $item->refresh()->quantity_received);

        // Distribution detail page displays explicit Discrepancy (-1) column
        $this->actingAs($baritoEmployee)
            ->get(route('stock-distribution.show', $distribution))
            ->assertOk()
            ->assertSee('Discrepancy')
            ->assertSee('-1');
    }

    public function test_distribution_create_prefills_items_from_receiving_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baritoEmployee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($baritoEmployee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-20T08:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 7],
            ],
        ]);

        $receiving = StockReceiving::firstOrFail();

        $this->actingAs($baritoEmployee)
            ->get(route('stock-receiving.show', $receiving))
            ->assertOk()
            ->assertSee('Distribute Stock');

        $this->actingAs($baritoEmployee)
            ->get(route('stock-distribution.create', ['from_receiving' => $receiving->id]))
            ->assertOk()
            ->assertSee("Pre-filled from receiving {$receiving->reference_number}")
            ->assertSee('OLIV-COF-36');
    }

    public function test_double_confirmation_is_blocked_without_duplicating_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baritoEmployee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $kerobokanEmployee = User::where('email', 'kerobokan@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)
            ->where('product_variant_id', $variant->id)
            ->update(['quantity' => 8]);

        $this->actingAs($baritoEmployee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity_sent' => 4],
            ],
        ]);

        $distribution = StockDistribution::firstOrFail();
        $item = $distribution->items()->firstOrFail();

        $this->actingAs($kerobokanEmployee)->post(route('stock-distribution.confirm', $distribution), [
            'items' => [['id' => $item->id, 'quantity_received' => 4]],
        ])->assertRedirect(route('stock-distribution.show', $distribution));

        $this->actingAs($kerobokanEmployee)
            ->from(route('stock-distribution.show', $distribution))
            ->post(route('stock-distribution.confirm', $distribution), [
                'items' => [['id' => $item->id, 'quantity_received' => 4]],
            ])
            ->assertRedirect(route('stock-distribution.show', $distribution))
            ->assertSessionHasErrors('distribution');

        $this->assertSame(4, Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(1, StockMovement::where('movement_type', StockMovementType::DistributionIn->value)->count());
    }

    public function test_insufficient_source_stock_fails_atomically(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variantA = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();
        $variantB = ProductVariant::where('sku', 'GISE-SND-38')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variantA->id)->update(['quantity' => 5]);
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variantB->id)->update(['quantity' => 2]);

        $this->actingAs($employee)
            ->from(route('stock-distribution.create'))
            ->post(route('stock-distribution.store'), [
                'source_store_id' => $barito->id,
                'destination_store_id' => $kerobokan->id,
                'sent_at' => '2026-12-19T10:00',
                'items' => [
                    ['product_variant_id' => $variantA->id, 'quantity_sent' => 3],
                    ['product_variant_id' => $variantB->id, 'quantity_sent' => 5],
                ],
            ])
            ->assertRedirect(route('stock-distribution.create'))
            ->assertSessionHasErrors('distribution');

        $this->assertSame(0, StockDistribution::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(5, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variantA->id)->value('quantity'));
        $this->assertSame(2, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variantB->id)->value('quantity'));
    }

    public function test_same_source_and_destination_store_fails_validation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)
            ->from(route('stock-distribution.create'))
            ->post(route('stock-distribution.store'), [
                'source_store_id' => $barito->id,
                'destination_store_id' => $barito->id,
                'sent_at' => '2026-12-19T10:00',
                'items' => [
                    ['product_variant_id' => $variant->id, 'quantity_sent' => 1],
                ],
            ])
            ->assertRedirect(route('stock-distribution.create'))
            ->assertSessionHasErrors('destination_store_id');
    }

    public function test_cancelling_in_transit_distribution_restores_source_stock_and_received_cannot_be_cancelled(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->update(['quantity' => 10]);

        $this->actingAs($employee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity_sent' => 4],
            ],
        ]);

        $first = StockDistribution::firstOrFail();
        $this->assertSame(6, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));

        $this->actingAs($employee)
            ->post(route('stock-distribution.cancel', $first))
            ->assertRedirect(route('stock-distribution.show', $first));

        $this->assertSame(StockDistributionStatus::Cancelled, $first->refresh()->status);
        $this->assertSame(10, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'movement_type' => StockMovementType::DistributionCancel->value,
            'quantity_before' => 6,
            'quantity_change' => 4,
            'quantity_after' => 10,
            'reference_type' => StockDistribution::class,
            'reference_id' => $first->id,
        ]);

        // Create and receive a second transfer, then verify cancel is blocked
        $this->actingAs($employee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T11:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity_sent' => 3],
            ],
        ]);

        $second = StockDistribution::query()->orderByDesc('id')->firstOrFail();
        $item = $second->items()->firstOrFail();
        $kerobokanEmployee = User::where('email', 'kerobokan@ilsproject.local')->firstOrFail();

        $this->actingAs($kerobokanEmployee)->post(route('stock-distribution.confirm', $second), [
            'items' => [['id' => $item->id, 'quantity_received' => 3]],
        ]);

        $this->actingAs($employee)
            ->from(route('stock-distribution.show', $second))
            ->post(route('stock-distribution.cancel', $second))
            ->assertRedirect(route('stock-distribution.show', $second))
            ->assertSessionHasErrors('distribution');

        $this->assertSame(StockDistributionStatus::Received, $second->refresh()->status);
    }

    public function test_owner_is_forbidden_from_all_stock_distribution_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->update(['quantity' => 5]);

        $this->actingAs($employee)->post(route('stock-distribution.store'), [
            'source_store_id' => $barito->id,
            'destination_store_id' => $kerobokan->id,
            'sent_at' => '2026-12-19T09:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity_sent' => 2],
            ],
        ]);

        $distribution = StockDistribution::firstOrFail();

        $this->actingAs($owner)->get(route('stock-distribution.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-distribution.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-distribution.store'), [])->assertForbidden();
        $this->actingAs($owner)->get(route('stock-distribution.show', $distribution))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-distribution.confirm', $distribution), [])->assertForbidden();
        $this->actingAs($owner)->post(route('stock-distribution.cancel', $distribution))->assertForbidden();
    }
}
