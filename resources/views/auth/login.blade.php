@extends('layouts.auth')

@section('title', __('ui.auth.title'))

@section('content')
    <h2 class="auth-card-title">{{ __('ui.auth.heading') }}</h2>
    <p class="auth-card-subtitle">{{ __('ui.auth.subheading') }}</p>

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="form-group">
            <label for="email" class="form-label">{{ __('ui.auth.email') }}</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                required
                autofocus
                autocomplete="username"
                placeholder="name@ilsproject.local"
            >
            @error('email')
                <div id="email-error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">{{ __('ui.auth.password') }}</label>
            <div class="input-password-wrap">
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    required
                    autocomplete="current-password"
                    placeholder="{{ __('ui.auth.password_placeholder') }}"
                >
                <button
                    type="button"
                    class="password-toggle-btn"
                    data-toggle-password="password"
                    data-label-show="{{ __('ui.auth.show') }}"
                    data-label-hide="{{ __('ui.auth.hide') }}"
                    aria-label="{{ __('ui.auth.show') }}"
                >{{ __('ui.auth.show') }}</button>
            </div>
            @error('password')
                <div id="password-error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-check">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <span>{{ __('ui.auth.remember') }}</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            {{ __('ui.auth.submit') }}
        </button>
    </form>
@endsection
