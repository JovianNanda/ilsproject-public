<?php

namespace App\Providers;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use App\Policies\InventoryPolicy;
use App\Policies\ProductPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.clean');

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Inventory::class, InventoryPolicy::class);

        Gate::define('manage-users', fn (User $user): bool => $user->isOwner());
        Gate::define('manage-products', fn (User $user): bool => $user->isEmployee());
        Gate::define('manage-stock-operations', fn (User $user): bool => $user->isEmployee());
        Gate::define('view-inventory', fn (User $user): bool => $user->isOwner() || $user->isEmployee());
        Gate::define('view-monitoring', fn (User $user): bool => $user->isOwner() || $user->isEmployee());
    }
}
