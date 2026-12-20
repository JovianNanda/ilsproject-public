<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\StockReceivingStatus;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockReceivingTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_receiving_index_and_create_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();

        $this->actingAs($employee)
            ->get(route('stock-receiving.index'))
            ->assertOk()
            ->assertSee('Receiving History')
            ->assertSee('Record Stock Receiving');

        $this->actingAs($employee)
            ->get(route('stock-receiving.create'))
            ->assertOk()
            ->assertSee('Batch Information')
            ->assertSee('Received Variants');
    }

    public function test_employee_can_record_multi_item_receiving_batch_and_log_movements(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();

        $variantA = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();
        $variantB = ProductVariant::where('sku', 'GISE-SND-38')->firstOrFail();

        $response = $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T10:30',
            'source_note' => 'Supplier Bandung Batch 1',
            'notes' => 'Checked and packed neatly',
            'items' => [
                ['product_variant_id' => $variantA->id, 'quantity' => 12, 'notes' => 'Box A'],
                ['product_variant_id' => $variantB->id, 'quantity' => 7, 'notes' => null],
            ],
        ]);

        $receiving = StockReceiving::firstOrFail();
        $response->assertRedirect(route('stock-receiving.show', $receiving));

        $this->assertSame('RCV-20261219-0001', $receiving->reference_number);
        $this->assertSame(StockReceivingStatus::Completed, $receiving->status);
        $this->assertSame($barito->id, $receiving->store_id);
        $this->assertSame($employee->id, $receiving->received_by);
        $this->assertCount(2, $receiving->items);

        $this->assertSame(12, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variantA->id)->value('quantity'));
        $this->assertSame(7, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variantB->id)->value('quantity'));
        $this->assertSame(0, Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variantA->id)->value('quantity'));
        $this->assertSame(0, Inventory::where('store_id', $kerobokan->id)->where('product_variant_id', $variantB->id)->value('quantity'));

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $variantA->id,
            'user_id' => $employee->id,
            'movement_type' => StockMovementType::Receiving->value,
            'quantity_before' => 0,
            'quantity_change' => 12,
            'quantity_after' => 12,
            'reference_type' => StockReceiving::class,
            'reference_id' => $receiving->id,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $variantB->id,
            'quantity_before' => 0,
            'quantity_change' => 7,
            'quantity_after' => 7,
            'reference_type' => StockReceiving::class,
            'reference_id' => $receiving->id,
        ]);

        $this->actingAs($employee)
            ->get(route('stock-receiving.show', $receiving))
            ->assertOk()
            ->assertSee('RCV-20261219-0001')
            ->assertSee('OLIV-COF-36')
            ->assertSee('GISE-SND-38');

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Live Audit')
            ->assertSee('OLIV-COF-36')
            ->assertDontSee('No Stock Movements Yet');
    }

    public function test_sequential_receiving_batches_accumulate_stock_and_increment_reference(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T09:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 5],
            ],
        ])->assertRedirect();

        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T14:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 8],
            ],
        ])->assertRedirect();

        $references = StockReceiving::query()->orderBy('id')->pluck('reference_number')->all();
        $this->assertSame(['RCV-20261219-0001', 'RCV-20261219-0002'], $references);

        $this->assertSame(13, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(2, StockMovement::count());

        $secondMovement = StockMovement::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame(5, $secondMovement->quantity_before);
        $this->assertSame(8, $secondMovement->quantity_change);
        $this->assertSame(13, $secondMovement->quantity_after);
    }

    public function test_receiving_validation_rejects_empty_zero_and_duplicate_variants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)
            ->from(route('stock-receiving.create'))
            ->post(route('stock-receiving.store'), [
                'store_id' => $barito->id,
                'received_at' => '2026-12-19T10:00',
                'items' => [],
            ])
            ->assertRedirect(route('stock-receiving.create'))
            ->assertSessionHasErrors('items');

        $this->actingAs($employee)
            ->from(route('stock-receiving.create'))
            ->post(route('stock-receiving.store'), [
                'store_id' => $barito->id,
                'received_at' => '2026-12-19T10:00',
                'items' => [
                    ['product_variant_id' => $variant->id, 'quantity' => 0],
                ],
            ])
            ->assertRedirect(route('stock-receiving.create'))
            ->assertSessionHasErrors('items.0.quantity');

        $this->actingAs($employee)
            ->from(route('stock-receiving.create'))
            ->post(route('stock-receiving.store'), [
                'store_id' => $barito->id,
                'received_at' => '2026-12-19T10:00',
                'items' => [
                    ['product_variant_id' => $variant->id, 'quantity' => 2],
                    ['product_variant_id' => $variant->id, 'quantity' => 3],
                ],
            ])
            ->assertRedirect(route('stock-receiving.create'))
            ->assertSessionHasErrors('items.0.product_variant_id');

        $this->assertSame(0, StockReceiving::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_variant_referenced_by_receiving_cannot_be_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T10:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 4],
            ],
        ]);

        // Even if stock is later set to 0, historical receiving item reference blocks deletion.
        Inventory::where('product_variant_id', $variant->id)->update(['quantity' => 0]);

        $this->actingAs($employee)
            ->delete(route('variants.destroy', $variant))
            ->assertSessionHasErrors('variant');

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }

    public function test_owner_is_forbidden_from_all_stock_receiving_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T10:00',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 2],
            ],
        ]);

        $receiving = StockReceiving::firstOrFail();

        $this->actingAs($owner)->get(route('stock-receiving.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-receiving.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-receiving.store'), [])->assertForbidden();
        $this->actingAs($owner)->get(route('stock-receiving.show', $receiving))->assertForbidden();
    }
}
