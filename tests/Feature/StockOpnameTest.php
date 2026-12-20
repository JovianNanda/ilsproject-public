<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\StockOpnameStatus;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_opname_index_and_create_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();

        $this->actingAs($employee)
            ->get(route('stock-opname.index'))
            ->assertOk()
            ->assertSee('Opname Sessions')
            ->assertSee('New Stock Opname');

        $this->actingAs($employee)
            ->get(route('stock-opname.create'))
            ->assertOk()
            ->assertSee('Session Information')
            ->assertSee('Counted Variants');
    }

    public function test_draft_opname_records_discrepancies_without_modifying_stock_until_finalized(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();

        $surplusVariant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();
        $shortageVariant = ProductVariant::where('sku', 'GISE-SND-38')->firstOrFail();
        $exactVariant = ProductVariant::where('sku', 'BECC-BLK-37')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $surplusVariant->id)->update(['quantity' => 5]);
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $shortageVariant->id)->update(['quantity' => 10]);
        Inventory::where('store_id', $barito->id)->where('product_variant_id', $exactVariant->id)->update(['quantity' => 4]);

        $response = $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'notes' => 'End of month shelf count',
            'items' => [
                ['product_variant_id' => $surplusVariant->id, 'physical_quantity' => 8, 'notes' => 'Found 3 extra pairs'],
                ['product_variant_id' => $shortageVariant->id, 'physical_quantity' => 7, 'notes' => '3 pairs missing'],
                ['product_variant_id' => $exactVariant->id, 'physical_quantity' => 4, 'notes' => 'Matches system'],
            ],
        ]);

        $opname = StockOpname::firstOrFail();
        $response->assertRedirect(route('stock-opname.show', $opname));

        $this->assertSame('OPN-20261219-0001', $opname->reference_number);
        $this->assertSame(StockOpnameStatus::Draft, $opname->status);
        $this->assertCount(3, $opname->items);

        $this->assertDatabaseHas('stock_opname_items', [
            'stock_opname_id' => $opname->id,
            'product_variant_id' => $surplusVariant->id,
            'system_quantity' => 5,
            'physical_quantity' => 8,
            'difference' => 3,
        ]);
        $this->assertDatabaseHas('stock_opname_items', [
            'stock_opname_id' => $opname->id,
            'product_variant_id' => $shortageVariant->id,
            'system_quantity' => 10,
            'physical_quantity' => 7,
            'difference' => -3,
        ]);
        $this->assertDatabaseHas('stock_opname_items', [
            'stock_opname_id' => $opname->id,
            'product_variant_id' => $exactVariant->id,
            'system_quantity' => 4,
            'physical_quantity' => 4,
            'difference' => 0,
        ]);

        // Inventory and movements must remain unchanged while in draft
        $this->assertSame(5, Inventory::where('store_id', $barito->id)->where('product_variant_id', $surplusVariant->id)->value('quantity'));
        $this->assertSame(10, Inventory::where('store_id', $barito->id)->where('product_variant_id', $shortageVariant->id)->value('quantity'));
        $this->assertSame(0, StockMovement::count());

        // Finalize opname
        $this->actingAs($employee)
            ->post(route('stock-opname.finalize', $opname))
            ->assertRedirect(route('stock-opname.show', $opname));

        $this->assertSame(StockOpnameStatus::Completed, $opname->refresh()->status);
        $this->assertSame(8, Inventory::where('store_id', $barito->id)->where('product_variant_id', $surplusVariant->id)->value('quantity'));
        $this->assertSame(7, Inventory::where('store_id', $barito->id)->where('product_variant_id', $shortageVariant->id)->value('quantity'));
        $this->assertSame(4, Inventory::where('store_id', $barito->id)->where('product_variant_id', $exactVariant->id)->value('quantity'));

        // Movements are logged ONLY for non-zero discrepancies
        $this->assertSame(2, StockMovement::count());
        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $surplusVariant->id,
            'movement_type' => StockMovementType::Opname->value,
            'quantity_before' => 5,
            'quantity_change' => 3,
            'quantity_after' => 8,
            'reference_type' => StockOpname::class,
            'reference_id' => $opname->id,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $shortageVariant->id,
            'movement_type' => StockMovementType::Opname->value,
            'quantity_before' => 10,
            'quantity_change' => -3,
            'quantity_after' => 7,
            'reference_type' => StockOpname::class,
            'reference_id' => $opname->id,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'product_variant_id' => $exactVariant->id,
        ]);

        // Double finalize must be rejected
        $this->actingAs($employee)
            ->from(route('stock-opname.show', $opname))
            ->post(route('stock-opname.finalize', $opname))
            ->assertRedirect(route('stock-opname.show', $opname))
            ->assertSessionHasErrors('opname');

        $this->assertSame(2, StockMovement::count());
    }

    public function test_cancelling_draft_opname_leaves_inventory_untouched_and_completed_cannot_be_cancelled(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->update(['quantity' => 6]);

        $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'items' => [
                ['product_variant_id' => $variant->id, 'physical_quantity' => 2],
            ],
        ]);

        $draft = StockOpname::firstOrFail();
        $this->actingAs($employee)
            ->post(route('stock-opname.cancel', $draft))
            ->assertRedirect(route('stock-opname.show', $draft));

        $this->assertSame(StockOpnameStatus::Cancelled, $draft->refresh()->status);
        $this->assertSame(6, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
        $this->assertSame(0, StockMovement::count());

        // Create and finalize a second opname, then verify cancel is blocked
        $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'items' => [
                ['product_variant_id' => $variant->id, 'physical_quantity' => 9],
            ],
        ]);

        $second = StockOpname::query()->orderByDesc('id')->firstOrFail();
        $this->actingAs($employee)->post(route('stock-opname.finalize', $second));

        $this->actingAs($employee)
            ->from(route('stock-opname.show', $second))
            ->post(route('stock-opname.cancel', $second))
            ->assertRedirect(route('stock-opname.show', $second))
            ->assertSessionHasErrors('opname');

        $this->assertSame(StockOpnameStatus::Completed, $second->refresh()->status);
    }

    public function test_opname_validation_rejects_empty_negative_and_duplicate_variants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)
            ->from(route('stock-opname.create'))
            ->post(route('stock-opname.store'), [
                'store_id' => $barito->id,
                'opname_date' => '2026-12-19',
                'items' => [],
            ])
            ->assertRedirect(route('stock-opname.create'))
            ->assertSessionHasErrors('items');

        $this->actingAs($employee)
            ->from(route('stock-opname.create'))
            ->post(route('stock-opname.store'), [
                'store_id' => $barito->id,
                'opname_date' => '2026-12-19',
                'items' => [
                    ['product_variant_id' => $variant->id, 'physical_quantity' => -1],
                ],
            ])
            ->assertRedirect(route('stock-opname.create'))
            ->assertSessionHasErrors('items.0.physical_quantity');

        $this->actingAs($employee)
            ->from(route('stock-opname.create'))
            ->post(route('stock-opname.store'), [
                'store_id' => $barito->id,
                'opname_date' => '2026-12-19',
                'items' => [
                    ['product_variant_id' => $variant->id, 'physical_quantity' => 1],
                    ['product_variant_id' => $variant->id, 'physical_quantity' => 2],
                ],
            ])
            ->assertRedirect(route('stock-opname.create'))
            ->assertSessionHasErrors('items.0.product_variant_id');

        $this->assertSame(0, StockOpname::count());
    }

    public function test_variant_referenced_by_opname_cannot_be_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'items' => [
                ['product_variant_id' => $variant->id, 'physical_quantity' => 0],
            ],
        ]);

        $this->actingAs($employee)
            ->delete(route('variants.destroy', $variant))
            ->assertSessionHasErrors('variant');

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }

    public function test_owner_is_forbidden_from_all_stock_opname_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'items' => [
                ['product_variant_id' => $variant->id, 'physical_quantity' => 0],
            ],
        ]);

        $opname = StockOpname::firstOrFail();

        $this->actingAs($owner)->get(route('stock-opname.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-opname.create'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-opname.count-sheet'))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-opname.store'), [])->assertForbidden();
        $this->actingAs($owner)->get(route('stock-opname.show', $opname))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-opname.pdf', $opname))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-opname.finalize', $opname))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-opname.cancel', $opname))->assertForbidden();
    }

    public function test_employee_can_download_printable_count_sheet_and_session_pdf(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $sheetResp = $this->actingAs($employee)->get(route('stock-opname.count-sheet', [
            'store_id' => $barito->id,
        ]));

        $sheetResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $sheetResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $sheetResp->getContent());

        $this->actingAs($employee)->post(route('stock-opname.store'), [
            'store_id' => $barito->id,
            'opname_date' => '2026-12-19',
            'items' => [
                ['product_variant_id' => $variant->id, 'physical_quantity' => 3],
            ],
        ]);

        $opname = StockOpname::firstOrFail();
        $sessionResp = $this->actingAs($employee)->get(route('stock-opname.pdf', $opname));

        $sessionResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $sessionResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $sessionResp->getContent());
    }
}
