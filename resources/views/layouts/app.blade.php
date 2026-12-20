<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="{{ __('ui.meta.app_description') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f4ef">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', __('ui.dashboard.title')) | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body
    data-unit-label="{{ __('ui.js.pairs') }}"
    data-not-allowed-label="{{ __('ui.js.not_allowed') }}"
    data-busy-label="{{ __('ui.js.processing') }}"
>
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

    <dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-dialog-title">
        <div class="confirm-dialog-body">
            <h2 id="confirm-dialog-title" class="confirm-dialog-title">{{ __('ui.dialog.confirm_title') }}</h2>
            <p class="confirm-dialog-message" data-confirm-message></p>
        </div>
        <div class="confirm-dialog-actions">
            <button type="button" class="btn btn-secondary btn-sm" data-confirm-cancel>{{ __('ui.dialog.cancel') }}</button>
            <button type="button" class="btn btn-danger btn-sm" data-confirm-accept>{{ __('ui.dialog.confirm_action') }}</button>
        </div>
    </dialog>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
