<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_english_and_switches_to_indonesian_and_back(): void
    {
        $owner = User::factory()->owner()->create();

        // Default English on login
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to your account');

        // Switch to Indonesian
        $this->from(route('login'))
            ->post(route('locale.update'), ['locale' => 'id'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda');

        // Authenticated UI reflects Indonesian across dashboard, priority labels, pagination, and PDF
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dasbor Inventaris')
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Keluar')
            ->assertSee('Prioritas Tinggi')
            ->assertSee('Unduh PDF')
            ->assertSee('Menu akun')
            ->assertSee('Cabang');

        $pdfResponse = $this->actingAs($owner)->get(route('reports.pdf', ['report_type' => 'restock_priority']));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Switch back to English
        $this->actingAs($owner)
            ->from(route('dashboard'))
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Inventory Dashboard')
            ->assertSee('User Management')
            ->assertSee('Sign Out');
    }

    public function test_invalid_locale_fails_validation(): void
    {
        $this->from(route('login'))
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('locale');
    }
}
