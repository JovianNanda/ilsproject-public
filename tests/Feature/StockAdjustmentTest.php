<?php

namespace Tests\Feature;

use App\Enums\StockAdjustmentStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_adjustment_index_and_create_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();

        $this->actingAs($employee)
            ->get(route('stock-adjustment.index'))
            ->assertOk()
            ->assertSee('Adjustment History')
            ->assertSee('Record Stock Adjustment');

        $this->actingAs($employee)
            ->get(route('stock-adjustment.create'))
            ->assertOk()
            ->assertSee('Manual Stock Correction')
            ->assertSee('Projected After Adjustment');
    }

    public function test_employee_can_record_increase_and_decrease_adjustments_with_movements(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $increaseResp = $this->actingAs($employee)->post(route('stock-adjustment.store'), [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'direction' => 'increase',
            'quantity' => 7,
            'adjusted_at' => '2026-12-19T10:00',
            'reason' => 'Found unrecorded stock in backroom',
        ]);

        $first = StockAdjustment::firstOrFail();
        $increaseResp->assertRedirect(route('stock-adjustment.show', $first));

        $this->assertSame('ADJ-20261219-0001', $first->reference_number);
        $this->assertSame(StockAdjustmentStatus::Completed, $first->status);
        $this->assertSame(0, $first->quantity_before);
        $this->assertSame(7, $first->quantity_change);
        $this->assertSame(7, $first->quantity_after);
        $this->assertSame(7, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'user_id' => $employee->id,
            'movement_type' => StockMovementType::Adjustment->value,
            'quantity_before' => 0,
            'quantity_change' => 7,
            'quantity_after' => 7,
            'reference_type' => StockAdjustment::class,
            'reference_id' => $first->id,
            'notes' => 'Found unrecorded stock in backroom',
        ]);

        $decreaseResp = $this->actingAs($employee)->post(route('stock-adjustment.store'), [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'direction' => 'decrease',
            'quantity' => 3,
            'adjusted_at' => '2026-12-19T15:00',
            'reason' => 'Damaged display pair written off',
        ]);

        $second = StockAdjustment::query()->orderByDesc('id')->firstOrFail();
        $decreaseResp->assertRedirect(route('stock-adjustment.show', $second));

        $this->assertSame('ADJ-20261219-0002', $second->reference_number);
        $this->assertSame(7, $second->quantity_before);
        $this->assertSame(-3, $second->quantity_change);
        $this->assertSame(4, $second->quantity_after);
        $this->assertSame(4, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'movement_type' => StockMovementType::Adjustment->value,
            'quantity_before' => 7,
            'quantity_change' => -3,
            'quantity_after' => 4,
            'reference_type' => StockAdjustment::class,
            'reference_id' => $second->id,
        ]);

        $this->actingAs($employee)
            ->get(route('stock-adjustment.show', $second))
            ->assertOk()
            ->assertSee('ADJ-20261219-0002')
            ->assertSee('Damaged display pair written off');
    }

    public function test_decrease_exceeding_current_stock_is_rejected_atomically(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->update(['quantity' => 2]);

        $this->actingAs($employee)
            ->from(route('stock-adjustment.create'))
            ->post(route('stock-adjustment.store'), [
                'store_id' => $barito->id,
                'product_variant_id' => $variant->id,
                'direction' => 'decrease',
                'quantity' => 5,
                'adjusted_at' => '2026-12-19T12:00',
                'reason' => 'Miscount correction attempt',
            ])
            ->assertRedirect(route('stock-adjustment.create'))
            ->assertSessionHasErrors('adjustment');

        $this->assertSame(0, StockAdjustment::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(2, Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)->value('quantity'));
    }

    public function test_adjustment_validation_rejects_missing_reason_zero_qty_and_invalid_direction(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)
            ->from(route('stock-adjustment.create'))
            ->post(route('stock-adjustment.store'), [
                'store_id' => $barito->id,
                'product_variant_id' => $variant->id,
                'direction' => 'increase',
                'quantity' => 2,
                'adjusted_at' => '2026-12-19T12:00',
                'reason' => 'no',
            ])
            ->assertRedirect(route('stock-adjustment.create'))
            ->assertSessionHasErrors('reason');

        $this->actingAs($employee)
            ->from(route('stock-adjustment.create'))
            ->post(route('stock-adjustment.store'), [
                'store_id' => $barito->id,
                'product_variant_id' => $variant->id,
                'direction' => 'invalid',
                'quantity' => 0,
                'adjusted_at' => '2026-12-19T12:00',
                'reason' => 'Valid reason',
            ])
            ->assertRedirect(route('stock-adjustment.create'))
            ->assertSessionHasErrors(['direction', 'quantity']);

        $this->assertSame(0, StockAdjustment::count());
    }

    public function test_variant_referenced_by_adjustment_cannot_be_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-adjustment.store'), [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'direction' => 'increase',
            'quantity' => 2,
            'adjusted_at' => '2026-12-19T12:00',
            'reason' => 'Initial adjustment check',
        ]);

        Inventory::where('product_variant_id', $variant->id)->update(['quantity' => 0]);

        $this->actingAs($employee)
            ->delete(route('variants.destroy', $variant))
            ->assertSessionHasErrors('variant');

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }

    public function test_owner_is_forbidden_from_all_stock_adjustment_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        $this->actingAs($employee)->post(route('stock-adjustment.store'), [
            'store_id' => $barito->id,
            'product_variant_id' => $variant->id,
            'direction' => 'increase',
            'quantity' => 2,
            'adjusted_at' => '2026-12-19T12:00',
            'reason' => 'Owner access test',
        ]);

        $adjustment = StockAdjustment::firstOrFail();

        $this->actingAs($owner)->get(route('stock-adjustment.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-adjustment.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('stock-adjustment.store'), [])->assertForbidden();
        $this->actingAs($owner)->get(route('stock-adjustment.show', $adjustment))->assertForbidden();
    }
}
