<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isEmployee();
    }

    public function view(User $user, Product $product): bool
    {
        return $user->isOwner() || $user->isEmployee();
    }

    public function create(User $user): bool
    {
        return $user->isEmployee();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isEmployee();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isEmployee();
    }
}
