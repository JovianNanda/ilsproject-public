<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\User;

class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isEmployee();
    }

    public function view(User $user, Inventory $inventory): bool
    {
        return $user->isOwner() || $user->isEmployee();
    }

    public function operate(User $user): bool
    {
        return $user->isEmployee();
    }
}
