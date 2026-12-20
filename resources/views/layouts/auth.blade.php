<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="{{ __('ui.meta.auth_description') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f4ef">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', __('ui.auth.title')) | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-busy-label="{{ __('ui.js.processing') }}">
    <main class="auth-shell">
        <div class="auth-split">
            <section class="auth-brand-panel" aria-label="Ilsproject Store Network">
                <div class="auth-brand-top">
                    <div class="auth-logo" aria-hidden="true">ILS</div>
                    <div>
                        <div class="auth-brand-name">Ilsproject Inventory</div>
                        <div class="auth-brand-sub">{{ __('ui.nav.brand_sub') }}</div>
                    </div>
                </div>

                <div>
                    <p class="auth-panel-kicker">{{ __('ui.auth.panel_kicker') }}</p>
                    <h1 class="auth-panel-heading">{{ __('ui.auth.panel_heading') }}</h1>
                    <p class="auth-panel-body">{{ __('ui.auth.panel_body') }}</p>
                </div>

                <div class="auth-branches">
                    <div class="auth-branches-label">{{ __('ui.auth.branches_heading') }}</div>
                    <div class="auth-branch-grid">
                        <div class="auth-branch-item">
                            <div class="auth-branch-name">Toko Barito</div>
                            <div class="auth-branch-addr">{{ __('ui.auth.barito_address') }}</div>
                        </div>
                        <div class="auth-branch-item">
                            <div class="auth-branch-name">Toko Kerobokan</div>
                            <div class="auth-branch-addr">{{ __('ui.auth.kerobokan_address') }}</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="auth-form-panel">
                <div class="auth-form-top">
                    <x-locale-switch />
                </div>

                @if (session('status'))
                    <x-alert type="success" :dismissible="true">
                        {{ session('status') }}
                    </x-alert>
                @endif

                @yield('content')

                <p class="auth-footer-note">
                    {{ __('ui.auth.footer') }}
                </p>
            </section>
        </div>
    </main>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
