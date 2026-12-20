<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_create_edit_and_toggle_employee_accounts(): void
    {
        $this->seed(StoreSeeder::class);
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $kerobokan = Store::where('code', 'KRB')->firstOrFail();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Staff & Owner Accounts');

        $createResponse = $this->actingAs($owner)->post(route('users.store'), [
            'name' => 'Ayu Lestari',
            'email' => 'ayu@ilsproject.local',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'store_id' => $barito->id,
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('users.index'));
        $created = User::where('email', 'ayu@ilsproject.local')->firstOrFail();
        $this->assertSame(UserRole::Employee, $created->role);
        $this->assertSame($barito->id, $created->store_id);
        $this->assertTrue($created->is_active);

        $updateResponse = $this->actingAs($owner)->put(route('users.update', $created), [
            'name' => 'Ayu Lestari Updated',
            'email' => 'ayu@ilsproject.local',
            'store_id' => $kerobokan->id,
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('users.index'));
        $created->refresh();
        $this->assertSame('Ayu Lestari Updated', $created->name);
        $this->assertSame($kerobokan->id, $created->store_id);

        $this->actingAs($owner)
            ->patch(route('users.toggle-status', $created))
            ->assertRedirect(route('users.index'));

        $this->assertFalse($created->refresh()->is_active);
    }

    public function test_owner_cannot_deactivate_own_account(): void
    {
        $owner = User::factory()->owner()->create(['is_active' => true]);

        $this->actingAs($owner)
            ->patch(route('users.toggle-status', $owner))
            ->assertSessionHasErrors('user');

        $this->assertTrue($owner->refresh()->is_active);
    }

    public function test_duplicate_email_fails_validation(): void
    {
        $owner = User::factory()->owner()->create(['email' => 'owner@ilsproject.local']);

        $this->actingAs($owner)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Duplicate',
                'email' => 'owner@ilsproject.local',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors('email');
    }

    public function test_employee_is_forbidden_from_all_user_management_routes(): void
    {
        $employee = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();

        $this->actingAs($employee)->get(route('users.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('users.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('users.store'), [])->assertForbidden();
        $this->actingAs($employee)->get(route('users.edit', $other))->assertForbidden();
        $this->actingAs($employee)->put(route('users.update', $other), [])->assertForbidden();
        $this->actingAs($employee)->delete(route('users.destroy', $other))->assertForbidden();
        $this->actingAs($employee)->patch(route('users.toggle-status', $other))->assertForbidden();
    }

    public function test_owner_can_delete_unused_employee_and_is_blocked_from_deleting_self_or_referenced_user(): void
    {
        $this->seed(StoreSeeder::class);
        $owner = User::factory()->owner()->create();
        $barito = Store::where('code', 'BRT')->firstOrFail();
        $unusedEmployee = User::factory()->employee()->create(['store_id' => $barito->id]);
        $activeHistoryEmployee = User::factory()->employee()->create(['store_id' => $barito->id]);

        // Self-delete blocked
        $this->actingAs($owner)
            ->delete(route('users.destroy', $owner))
            ->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $owner->id]);

        // Unused employee deleted cleanly
        $this->actingAs($owner)
            ->delete(route('users.destroy', $unusedEmployee))
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $unusedEmployee->id]);

        // Referenced employee cannot be deleted
        \DB::table('stock_receivings')->insert([
            'reference_number' => 'RCV-20261220-0001',
            'store_id' => $barito->id,
            'received_by' => $activeHistoryEmployee->id,
            'received_at' => now(),
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('users.destroy', $activeHistoryEmployee))
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $activeHistoryEmployee->id]);
    }
}
