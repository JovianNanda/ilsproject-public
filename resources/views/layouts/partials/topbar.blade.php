@php
    $user = auth()->user();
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

        <div class="user-chip">
            <div class="user-meta">
                <div class="user-name">{{ $user?->name }}</div>
                <div class="user-store">
                    {{ $user?->store?->name ?? __('ui.topbar.all_stores') }}
                </div>
            </div>
            <x-badge :variant="$user?->isOwner() ? 'accent' : 'info'">
                {{ $user?->role?->label() }}
            </x-badge>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="topbar-logout-form">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">{{ __('ui.topbar.sign_out') }}</button>
        </form>
    </div>
</header>
