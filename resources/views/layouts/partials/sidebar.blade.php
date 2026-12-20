@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user?->name ?? 'IL')))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<aside id="app-sidebar" class="sidebar" aria-label="Primary Sidebar">
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-brand">
            <span class="sidebar-brand-mark" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="32" height="32" fill="none">
                    <rect width="32" height="32" rx="7" fill="#191614"/>
                    <rect x="6" y="8" width="4" height="16" rx="1.5" fill="#fafaf9"/>
                    <rect x="13" y="8" width="4" height="16" rx="1.5" fill="#8c5a3c"/>
                    <path d="M13 20h12v4H13z" fill="#fafaf9" opacity="0.95"/>
                    <circle cx="24" cy="11" r="3" fill="#c08a64"/>
                </svg>
            </span>
            <span>
                <span class="sidebar-brand-title">Ilsproject</span>
                <span class="sidebar-brand-sub">{{ __('ui.nav.brand_sub') }}</span>
            </span>
        </a>
        <button id="sidebar-close-btn" type="button" class="sidebar-close-btn" aria-label="{{ __('ui.nav.close_menu') }}">&times;</button>
    </div>

    <nav class="sidebar-nav" aria-label="Main Navigation">
        <div class="nav-section">
            <div class="nav-section-label">{{ __('ui.nav.dashboard_section') }}</div>
            <ul class="nav-list">
                <li>
                    <a
                        href="{{ route('dashboard') }}"
                        class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                        @if (request()->routeIs('dashboard')) aria-current="page" @endif
                    >
                        <span class="nav-link-inner">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"/>
                                <rect x="14" y="3" width="7" height="7" rx="1"/>
                                <rect x="3" y="14" width="7" height="7" rx="1"/>
                                <rect x="14" y="14" width="7" height="7" rx="1"/>
                            </svg>
                            <span>{{ __('ui.nav.overview') }}</span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="nav-section">
            <div class="nav-section-label">{{ __('ui.nav.inventory_section') }}</div>
            <ul class="nav-list">
                @can('manage-products')
                    <li>
                        <a
                            href="{{ route('products.index') }}"
                            class="nav-link {{ request()->routeIs('products.*', 'catalog-attributes.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('products.*', 'catalog-attributes.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                </svg>
                                <span>{{ __('ui.nav.products') }}</span>
                            </span>
                        </a>
                    </li>
                @endcan

                @can('view-inventory')
                    <li>
                        <a
                            href="{{ route('stock-overview.index') }}"
                            class="nav-link {{ request()->routeIs('stock-overview.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('stock-overview.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3v18h18"/>
                                    <path d="M7 14l4-4 4 3 5-6"/>
                                </svg>
                                <span>{{ __('ui.nav.stock_overview') }}</span>
                            </span>
                        </a>
                    </li>
                @endcan

                @can('manage-stock-operations')
                    <li>
                        <a
                            href="{{ route('stock-receiving.index') }}"
                            class="nav-link {{ request()->routeIs('stock-receiving.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('stock-receiving.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3v12"/>
                                    <path d="M7 10l5 5 5-5"/>
                                    <path d="M5 20h14"/>
                                </svg>
                                <span>{{ __('ui.nav.stock_receiving') }}</span>
                            </span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="{{ route('stock-distribution.index') }}"
                            class="nav-link {{ request()->routeIs('stock-distribution.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('stock-distribution.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17 3l4 4-4 4"/>
                                    <path d="M3 7h18"/>
                                    <path d="M7 21l-4-4 4-4"/>
                                    <path d="M21 17H3"/>
                                </svg>
                                <span>{{ __('ui.nav.stock_distribution') }}</span>
                            </span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="{{ route('stock-opname.index') }}"
                            class="nav-link {{ request()->routeIs('stock-opname.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('stock-opname.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 11l3 3L22 4"/>
                                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                                </svg>
                                <span>{{ __('ui.nav.stock_opname') }}</span>
                            </span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="{{ route('stock-adjustment.index') }}"
                            class="nav-link {{ request()->routeIs('stock-adjustment.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('stock-adjustment.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                </svg>
                                <span>{{ __('ui.nav.stock_adjustment') }}</span>
                            </span>
                        </a>
                    </li>
                @endcan
            </ul>
        </div>

        @can('view-monitoring')
            <div class="nav-section">
                <div class="nav-section-label">{{ __('ui.nav.monitoring_section') }}</div>
                <ul class="nav-list">
                    <li>
                        <a
                            href="{{ route('restock-priority.index') }}"
                            class="nav-link {{ request()->routeIs('restock-priority.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('restock-priority.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                    <line x1="12" y1="9" x2="12" y2="13"/>
                                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                                </svg>
                                <span>{{ __('ui.nav.restock_priority') }}</span>
                            </span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="{{ route('stock-history.index') }}"
                            class="nav-link {{ request()->routeIs('stock-history.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('stock-history.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <polyline points="12 7 12 12 15 15"/>
                                </svg>
                                <span>{{ __('ui.nav.stock_history') }}</span>
                            </span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="{{ route('reports.index') }}"
                            class="nav-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('reports.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                                <span>{{ __('ui.nav.reports') }}</span>
                            </span>
                        </a>
                    </li>
                </ul>
            </div>
        @endcan

        @can('manage-users')
            <div class="nav-section">
                <div class="nav-section-label">{{ __('ui.nav.system_section') }}</div>
                <ul class="nav-list">
                    <li>
                        <a
                            href="{{ route('users.index') }}"
                            class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('users.*')) aria-current="page" @endif
                        >
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                <span>{{ __('ui.nav.user_management') }}</span>
                            </span>
                        </a>
                    </li>
                </ul>
            </div>
        @endcan
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user-card">
            <div class="sidebar-user-row">
                <span class="sidebar-avatar {{ $user?->isOwner() ? 'is-owner' : '' }}" aria-hidden="true">{{ $initials }}</span>
                <div class="sidebar-user-info">
                    <div class="sidebar-account-name">{{ $user?->name }}</div>
                    <div class="sidebar-account-meta">
                        {{ $user?->role?->label() }} &middot; {{ $user?->store?->name ?? __('ui.topbar.all_stores') }}
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="sidebar-mobile-logout">
                @csrf
                <button type="submit" class="btn sidebar-signout-btn">{{ __('ui.topbar.sign_out') }}</button>
            </form>
        </div>

        <div class="sidebar-branches-note">Toko Barito &middot; Toko Kerobokan</div>
    </div>
</aside>
