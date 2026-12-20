@extends('layouts.app')

@section('title', __('ui.forms.update_account_title'))
@section('page-title', __('ui.forms.update_account_title'))
@section('page-subtitle', $targetUser->name.' · '.$targetUser->role->label())

@section('content')
    <div class="form-shell">
        <x-section-card :title="__('ui.forms.update_account_title')" :subtitle="__('ui.forms.update_account_sub')">
            <x-slot:actions>
                <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.back_to_users') }}</a>
            </x-slot:actions>

            <form method="POST" action="{{ route('users.update', $targetUser) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="name" class="form-label">{{ __('ui.forms.full_name') }}</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $targetUser->name) }}" class="form-control @error('name') is-invalid @enderror" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror required>
                    @error('name')
                        <div id="name-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">{{ __('ui.forms.email_address') }}</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $targetUser->email) }}" class="form-control @error('email') is-invalid @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
                    @error('email')
                        <div id="email-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                @if ($targetUser->isEmployee())
                    <div class="form-group">
                        <label for="store_id" class="form-label">{{ __('ui.forms.assigned_store') }}</label>
                        <select id="store_id" name="store_id" class="form-control @error('store_id') is-invalid @enderror" @error('store_id') aria-invalid="true" aria-describedby="store_id-error" @enderror>
                            <option value="">{{ __('ui.forms.all_stores_supervisor') }}</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" {{ (string) old('store_id', $targetUser->store_id) === (string) $store->id ? 'selected' : '' }}>
                                    {{ $store->name }} ({{ $store->code }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-hint">{{ __('ui.forms.all_stores_supervisor_hint') }}</div>
                        @error('store_id')
                            <div id="store_id-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="password" class="form-label">{{ __('ui.forms.new_password_optional') }}</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')
                            <div id="password-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">{{ __('ui.forms.confirm_new_password') }}</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $targetUser->is_active ? '1' : '0') === '1' ? 'checked' : '' }}>
                        <span>{{ __('ui.forms.account_active') }}</span>
                    </label>
                    @error('is_active')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="action-row">
                    <button type="submit" class="btn btn-primary">{{ __('ui.forms.save_changes') }}</button>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">{{ __('ui.actions.cancel') }}</a>
                </div>
            </form>
        </x-section-card>
    </div>
@endsection
