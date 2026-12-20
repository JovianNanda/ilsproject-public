<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\Store;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = $request->string('search')->toString() ?: null;
        $storeId = $request->filled('store_id') ? $request->integer('store_id') : null;
        $status = $request->string('status')->toString() ?: null;

        return view('users.index', [
            'users' => $this->userService->listUsers($search, $storeId, $status),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'filters' => [
                'search' => $search,
                'store_id' => $storeId,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', [
            'stores' => Store::query()->active()->orderBy('id')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = $this->userService->createEmployee($request->validated());

        return redirect()
            ->route('users.index')
            ->with('status', "Employee account [{$user->name}] created successfully.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', [
            'targetUser' => $user->load('store'),
            'stores' => Store::query()->active()->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        try {
            $updated = $this->userService->updateUser($user, $request->validated(), $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['is_active' => $e->getMessage()]);
        }

        return redirect()
            ->route('users.index')
            ->with('status', "User [{$updated->name}] updated successfully.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        try {
            $updated = $this->userService->toggleStatus($user, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['user' => $e->getMessage()]);
        }

        $label = $updated->is_active ? __('ui.status.activated') : __('ui.status.deactivated');

        return redirect()
            ->route('users.index')
            ->with('status', __('ui.messages.user_status_updated', ['name' => $updated->name, 'status' => $label]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;

        try {
            $this->userService->deleteUser($user, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['user' => $e->getMessage()]);
        }

        return redirect()
            ->route('users.index')
            ->with('status', __('ui.messages.user_deleted', ['name' => $name]));
    }
}
