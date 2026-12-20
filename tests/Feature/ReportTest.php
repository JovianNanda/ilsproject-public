<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_all_monitoring_and_report_routes(): void
    {
        $this->get(route('restock-priority.index'))->assertRedirect(route('login'));
        $this->get(route('stock-history.index'))->assertRedirect(route('login'));
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.pdf'))->assertRedirect(route('login'));
    }

    public function test_owner_and_employee_can_preview_all_report_types(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();

        foreach (['stock_summary', 'stock_movements', 'restock_priority'] as $type) {
            $this->actingAs($owner)
                ->get(route('reports.index', ['report_type' => $type]))
                ->assertOk()
                ->assertSee('Download PDF');

            $this->actingAs($employee)
                ->get(route('reports.index', ['report_type' => $type]))
                ->assertOk()
                ->assertSee('Download PDF');
        }
    }

    public function test_owner_and_employee_can_export_valid_pdf_for_all_report_types(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)
            ->update(['minimum_stock' => 10]);

        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T09:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 3]],
        ]);

        foreach (['stock_summary', 'stock_movements', 'restock_priority'] as $type) {
            $response = $this->actingAs($owner)->get(route('reports.pdf', [
                'report_type' => $type,
                'store_id' => $barito->id,
            ]));

            $response->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
            $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
        }
    }

    public function test_invalid_report_type_fails_validation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();

        $this->actingAs($owner)
            ->from(route('reports.index'))
            ->get(route('reports.index', ['report_type' => 'unknown_type']))
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors('report_type');
    }

    public function test_guest_is_redirected_from_csv_export(): void
    {
        $this->get(route('reports.csv'))->assertRedirect(route('login'));
    }

    public function test_owner_and_employee_can_export_valid_csv_for_all_report_types(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@ilsproject.local')->firstOrFail();
        $employee = User::where('email', 'barito@ilsproject.local')->firstOrFail();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $variant = ProductVariant::where('sku', 'OLIV-COF-36')->firstOrFail();

        Inventory::where('store_id', $barito->id)->where('product_variant_id', $variant->id)
            ->update(['minimum_stock' => 10]);

        $this->actingAs($employee)->post(route('stock-receiving.store'), [
            'store_id' => $barito->id,
            'received_at' => '2026-12-19T09:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 3]],
        ]);

        foreach (['stock_summary', 'stock_movements', 'restock_priority'] as $type) {
            $response = $this->actingAs($owner)->get(route('reports.csv', [
                'report_type' => $type,
                'store_id' => $barito->id,
            ]));

            $response->assertOk();
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
            $this->assertStringContainsString('.csv', (string) $response->headers->get('content-disposition'));

            $content = $response->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
            $this->assertStringContainsString('OLIV-COF-36', $content);
        }
    }
}
