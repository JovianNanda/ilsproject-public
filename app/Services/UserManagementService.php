<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagementService
{
    public function listUsers(
        ?string $search = null,
        ?int $storeId = null,
        ?string $status = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = User::query()->with('store');

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($storeId !== null) {
            $query->where('store_id', $storeId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEmployee(array $data): User
    {
        return User::create([
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'password' => Hash::make((string) $data['password']),
            'role' => UserRole::Employee,
            'store_id' => $data['store_id'] ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data, User $actor): User
    {
        $isActive = (bool) ($data['is_active'] ?? false);

        if ($actor->id === $user->id && ! $isActive) {
            throw new \DomainException('You cannot deactivate your own owner account.');
        }

        $attributes = [
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'store_id' => $user->isOwner() ? null : ($data['store_id'] ?: null),
            'is_active' => $isActive,
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make((string) $data['password']);
        }

        $user->update($attributes);

        return $user->refresh();
    }

    public function toggleStatus(User $user, User $actor): User
    {
        if ($actor->id === $user->id && $user->is_active) {
            throw new \DomainException(__('ui.messages.user_deactivate_self'));
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return $user->refresh();
    }

    public function deleteUser(User $user, User $actor): void
    {
        DB::transaction(function () use ($user, $actor): void {
            if ($actor->id === $user->id) {
                throw new \DomainException(__('ui.messages.user_delete_self'));
            }

            if ($user->isOwner()) {
                throw new \DomainException(__('ui.messages.user_delete_owner'));
            }

            $isReferenced = DB::table('stock_movements')->where('user_id', $user->id)->exists()
                || DB::table('stock_receivings')->where('received_by', $user->id)->exists()
                || DB::table('stock_distributions')->where('created_by', $user->id)->exists()
                || DB::table('stock_distributions')->where('confirmed_by', $user->id)->exists()
                || DB::table('stock_opnames')->where('conducted_by', $user->id)->exists()
                || DB::table('stock_adjustments')->where('adjusted_by', $user->id)->exists();

            if ($isReferenced) {
                throw new \DomainException(__('ui.messages.user_delete_referenced'));
            }

            $user->delete();
        });
    }
}
