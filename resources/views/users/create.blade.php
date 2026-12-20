@extends('layouts.app')

@section('title', 'Add Employee')
@section('page-title', 'Add Employee')
@section('page-subtitle', 'Create a new employee account for Toko Barito or Toko Kerobokan')

@section('content')
    <div class="placeholder-box">
        <x-section-card title="New Employee Account" subtitle="Role is assigned as Employee (Karyawan)">
            <x-slot:actions>
                <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">Back to Users</a>
            </x-slot:actions>

            <form method="POST" action="{{ route('users.store') }}">
                @csrf

                <div class="form-group">
                    <label for="name" class="form-label">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="store_id" class="form-label">Assigned Store</label>
                    <select id="store_id" name="store_id" class="form-control @error('store_id') is-invalid @enderror">
                        <option value="">All Stores (Supervisor / Multi-Store)</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" {{ (string) old('store_id') === (string) $store->id ? 'selected' : '' }}>
                                {{ $store->name }} ({{ $store->code }})
                            </option>
                        @endforeach
                    </select>
                    <div style="margin-top: 4px; font-size: 12px; color: var(--text-muted);">
                        Leave on All Stores for a supervisor managing both branches, or assign a single store to restrict stock operations to that branch.
                    </div>
                    @error('store_id')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="password" class="form-label">Password (min. 8 characters)</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                        <span>Account is active (can sign in immediately)</span>
                    </label>
                </div>

                <div class="action-row">
                    <button type="submit" class="btn btn-primary">Create Employee</button>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </x-section-card>
    </div>
@endsection
