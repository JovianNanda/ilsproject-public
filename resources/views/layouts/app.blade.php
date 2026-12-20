<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f4ef">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', __('ui.dashboard.title')) — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a href="#main-content" class="skip-link">{{ __('ui.nav.skip_to_content') }}</a>

    <div class="app-shell">
        @include('layouts.partials.sidebar')

        <div id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></div>

        <div class="main-wrapper">
            @include('layouts.partials.topbar')

            <main id="main-content" class="main-content" tabindex="-1">
                @if (session('status'))
                    <x-alert type="success" :dismissible="true">
                        {{ session('status') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert type="danger" :dismissible="true">
                        {{ $errors->first() }}
                    </x-alert>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
