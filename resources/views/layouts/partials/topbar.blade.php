@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user?->name ?? 'IL')))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<header class="topbar">
    <div class="topbar-left">
        <button
            id="mobile-menu-btn"
            type="button"
            class="mobile-menu-btn"
            aria-label="{{ __('ui.nav.menu') }}"
            aria-controls="app-sidebar"
            aria-expanded="false"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
            <span class="mobile-menu-label">{{ __('ui.nav.menu') }}</span>
        </button>
        <div class="topbar-heading">
            <h1 class="page-title">@yield('page-title', __('ui.dashboard.page_title'))</h1>
            @hasSection('page-subtitle')
                <p class="page-subtitle">@yield('page-subtitle')</p>
            @endif
        </div>
    </div>

    <div class="topbar-right">
        <x-locale-switch />

        <div class="account-menu" data-account-menu>
            <button
                id="account-menu-trigger"
                type="button"
                class="account-trigger"
                aria-haspopup="menu"
                aria-expanded="false"
                aria-controls="account-menu-panel"
                aria-label="{{ __('ui.topbar.account_menu') }}"
            >
                <span class="account-avatar {{ $user?->isOwner() ? 'is-owner' : '' }}" aria-hidden="true">{{ $initials }}</span>
                <span class="account-trigger-name">{{ $user?->name }}</span>
                <svg class="account-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </button>

            <div
                id="account-menu-panel"
                class="account-dropdown"
                role="menu"
                aria-labelledby="account-menu-trigger"
                hidden
            >
                <div class="account-dropdown-head">
                    <div class="account-dropdown-name">{{ $user?->name }}</div>
                    <div class="account-dropdown-email">{{ $user?->email }}</div>
                </div>

                <div class="account-details">
                    <div class="account-detail-row">
                        <span class="account-detail-label">{{ __('ui.table.role') }}</span>
                        <x-badge :variant="$user?->isOwner() ? 'accent' : 'info'">
                            {{ $user?->role?->label() }}
                        </x-badge>
                    </div>
                    <div class="account-detail-row">
                        <span class="account-detail-label">{{ __('ui.topbar.branch') }}</span>
                        <span class="account-detail-value">
                            {{ $user?->store?->name ?? __('ui.topbar.all_stores') }}
                            @if ($user?->store?->address)
                                <span class="account-detail-address">{{ $user->store->address }}</span>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="account-dropdown-foot">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn account-logout-btn" role="menuitem">
                            {{ __('ui.topbar.sign_out') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
