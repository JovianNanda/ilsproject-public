<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_renders_for_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Sign in to your account');
    }

    public function test_owner_can_authenticate_and_reach_dashboard(): void
    {
        $owner = User::factory()->owner()->create([
            'email' => 'owner@ilsproject.local',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'owner@ilsproject.local',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_employee_can_authenticate_and_reach_dashboard(): void
    {
        $store = Store::create([
            'name' => 'Toko Barito',
            'code' => 'BRT',
            'address' => 'Barito, Bali',
        ]);

        $employee = User::factory()->employee($store)->create([
            'email' => 'barito@ilsproject.local',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'barito@ilsproject.local',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_invalid_credentials_fail_authentication(): void
    {
        User::factory()->owner()->create([
            'email' => 'owner@ilsproject.local',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'owner@ilsproject.local',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        User::factory()->employee()->inactive()->create([
            'email' => 'inactive@ilsproject.local',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inactive@ilsproject.local',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_authenticated_user_is_logged_out_by_middleware(): void
    {
        $user = User::factory()->employee()->inactive()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->owner()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_protected_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }
}
