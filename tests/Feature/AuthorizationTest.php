<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_access_dashboard_monitoring_and_user_management(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('stock-overview.index'))->assertOk();
        $this->actingAs($owner)->get(route('restock-priority.index'))->assertOk();
        $this->actingAs($owner)->get(route('stock-history.index'))->assertOk();
        $this->actingAs($owner)->get(route('reports.index'))->assertOk();
        $this->actingAs($owner)->get(route('users.index'))->assertOk();
    }

    public function test_owner_is_forbidden_from_employee_operational_routes(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('products.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-receiving.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-distribution.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-opname.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('stock-adjustment.index'))->assertForbidden();
    }

    public function test_employee_can_access_dashboard_operations_and_monitoring(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)->get(route('dashboard'))->assertOk();
        $this->actingAs($employee)->get(route('products.index'))->assertOk();
        $this->actingAs($employee)->get(route('stock-overview.index'))->assertOk();
        $this->actingAs($employee)->get(route('stock-receiving.index'))->assertOk();
        $this->actingAs($employee)->get(route('stock-distribution.index'))->assertOk();
        $this->actingAs($employee)->get(route('stock-opname.index'))->assertOk();
        $this->actingAs($employee)->get(route('stock-adjustment.index'))->assertOk();
        $this->actingAs($employee)->get(route('restock-priority.index'))->assertOk();
        $this->actingAs($employee)->get(route('stock-history.index'))->assertOk();
        $this->actingAs($employee)->get(route('reports.index'))->assertOk();
    }

    public function test_employee_is_forbidden_from_user_management(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)->get(route('users.index'))->assertForbidden();
    }

    public function test_sidebar_navigation_hides_unauthorized_links_per_role(): void
    {
        $owner = User::factory()->owner()->create();
        $employee = User::factory()->employee()->create();

        $ownerResponse = $this->actingAs($owner)->get(route('dashboard'));
        $ownerResponse->assertSee('User Management');
        $ownerResponse->assertDontSee('Stock Receiving');
        $ownerResponse->assertDontSee('Stock Opname');

        $employeeResponse = $this->actingAs($employee)->get(route('dashboard'));
        $employeeResponse->assertSee('Stock Receiving');
        $employeeResponse->assertSee('Products');
        $employeeResponse->assertDontSee('User Management');
    }
}
