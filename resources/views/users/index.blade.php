@extends('layouts.app')

@section('title', __('ui.pages.users_title'))
@section('page-title', __('ui.pages.users_title'))
@section('page-subtitle', __('ui.pages.users_subtitle'))

@section('content')
    <x-section-card :title="__('ui.pages.users_card')" :subtitle="__('ui.forms.users_card_sub')">
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.add_employee') }}</a>
        </x-slot:actions>

        <form method="GET" action="{{ route('users.index') }}" class="filter-form">
            <div>
                <label for="store_id" class="form-label">{{ __('ui.filters.store') }}</label>
                <select id="store_id" name="store_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_stores') }}</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" {{ $filters['store_id'] === $store->id ? 'selected' : '' }}>
                            {{ $store->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="form-label">{{ __('ui.filters.status') }}</label>
                <select id="status" name="status" class="form-control">
                    <option value="">{{ __('ui.filters.all_statuses') }}</option>
                    <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>{{ __('ui.status.active') }}</option>
                    <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>{{ __('ui.status.inactive') }}</option>
                </select>
            </div>

            <div>
                <label for="search" class="form-label">{{ __('ui.filters.search') }}</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    class="form-control"
                    placeholder="{{ __('ui.filters.search_user_placeholder') }}"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['store_id'] || $filters['status'] || $filters['search'])
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($users->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_users_title')"
                :message="__('ui.empty.no_users_message')"
            >
                <x-slot:action>
                    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.add_employee') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.name') }}</th>
                            <th>{{ __('ui.table.email') }}</th>
                            <th>{{ __('ui.table.role') }}</th>
                            <th>{{ __('ui.table.assigned_store') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                            <th>{{ __('ui.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong></td>
                                <td>{{ $account->email }}</td>
                                <td>
                                    <x-badge :variant="$account->isOwner() ? 'accent' : 'info'">
                                        {{ $account->role->label() }}
                                    </x-badge>
                                </td>
                                <td>{{ $account->store?->name ?? __('ui.topbar.all_stores') }}</td>
                                <td>
                                    <x-badge :variant="$account->is_active ? 'success' : 'neutral'">
                                        {{ $account->is_active ? __('ui.status.active') : __('ui.status.inactive') }}
                                    </x-badge>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <a href="{{ route('users.edit', $account) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.edit') }}</a>

                                        @if (auth()->id() !== $account->id)
                                            <form method="POST" action="{{ route('users.toggle-status', $account) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-ghost btn-sm">
                                                    {{ $account->is_active ? __('ui.actions.deactivate') : __('ui.actions.activate') }}
                                                </button>
                                            </form>

                                            @if (! $account->isOwner())
                                                <form
                                                    method="POST"
                                                    action="{{ route('users.destroy', $account) }}"
                                                    data-confirm="{{ __('ui.confirm.delete_user', ['name' => $account->name]) }}"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.actions.delete') }}</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links() }}
        @endif
    </x-section-card>
@endsection
