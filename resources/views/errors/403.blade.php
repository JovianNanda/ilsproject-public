<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f4ef">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>403 — {{ __('ui.pages.forbidden_title') }} — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="error-shell">
        <div class="error-card">
            <div class="error-code">403</div>
            <h1 style="margin: 0 0 8px; font-size: 20px;">{{ __('ui.pages.forbidden_title') }}</h1>
            <p style="margin: 0 0 22px; color: var(--text-secondary);">
                {{ __('ui.pages.forbidden_message') }}
            </p>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">{{ __('ui.actions.back_to_dashboard') }}</a>
        </div>
    </main>
</body>
</html>
