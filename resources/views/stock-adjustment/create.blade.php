@extends('layouts.app')

@section('title', __('ui.actions.record_adjustment'))
@section('page-title', __('ui.actions.record_adjustment'))
@section('page-subtitle', __('ui.pages.stock_adjustment_subtitle'))

@section('content')
    @php
        $defaultStoreId = old('store_id', auth()->user()?->store_id ?? $stores->first()?->id);
        $defaultAdjustedAt = old('adjusted_at', now()->format('Y-m-d\TH:i'));
        $defaultDirection = old('direction', 'increase');
    @endphp

    <div class="form-shell">
        <form
            method="POST"
            action="{{ route('stock-adjustment.store') }}"
            data-adjustment-form
            data-unit-label="{{ __('ui.js.pairs') }}"
            data-not-allowed-label="{{ __('ui.js.not_allowed') }}"
        >
            @csrf

            <script type="application/json" data-stock-map>@json($stockMap)</script>

            <x-section-card :title="__('ui.forms.manual_correction')" :subtitle="__('ui.forms.manual_correction_sub')">
                <x-slot:actions>
                    <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.back_to_adjustments') }}</a>
                </x-slot:actions>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="store_id" class="form-label">{{ __('ui.table.store') }}</label>
                        @if (auth()->user()?->isStoreScoped())
                            <input type="hidden" name="store_id" value="{{ auth()->user()->store_id }}" data-source-store>
                            <input
                                id="store_id"
                                type="text"
                                class="form-control"
                                value="{{ auth()->user()->store?->name }} ({{ auth()->user()->store?->code }})"
                                readonly
                                disabled
                            >
                            <div class="form-hint">{{ __('ui.forms.locked_store_hint') }}</div>
                        @else
                            <select id="store_id" name="store_id" data-source-store class="form-control @error('store_id') is-invalid @enderror" @error('store_id') aria-invalid="true" aria-describedby="store_id-error" @enderror required>
                                <option value="">{{ __('ui.forms.select_store') }}</option>
                                @foreach ($stores as $store)
                                    <option value="{{ $store->id }}" {{ (string) $defaultStoreId === (string) $store->id ? 'selected' : '' }}>
                                        {{ $store->name }} ({{ $store->code }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('store_id')
                            <div id="store_id-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="adjusted_at" class="form-label">{{ __('ui.forms.adjustment_date') }}</label>
                        <input
                            id="adjusted_at"
                            type="datetime-local"
                            name="adjusted_at"
                            value="{{ $defaultAdjustedAt }}"
                            class="form-control @error('adjusted_at') is-invalid @enderror"
                            @error('adjusted_at') aria-invalid="true" aria-describedby="adjusted_at-error" @enderror
                            required
                        >
                        @error('adjusted_at')
                            <div id="adjusted_at-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="product_variant_id" class="form-label">{{ __('ui.forms.product_variant_sku') }}</label>
                    <select id="product_variant_id" name="product_variant_id" data-variant-select class="form-control @error('product_variant_id') is-invalid @enderror" @error('product_variant_id') aria-invalid="true" aria-describedby="product_variant_id-error" @enderror required>
                        <option value="">{{ __('ui.forms.select_variant') }}</option>
                        @foreach ($variants as $variant)
                            <option
                                value="{{ $variant->id }}"
                                {{ (string) old('product_variant_id') === (string) $variant->id ? 'selected' : '' }}
                            >
                                {{ $variant->sku }} | {{ $variant->product?->name }} / {{ $variant->color?->name }} / {{ $variant->size?->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_variant_id')
                        <div id="product_variant_id-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="direction" class="form-label">{{ __('ui.forms.direction') }}</label>
                        <select id="direction" name="direction" data-adjustment-direction class="form-control @error('direction') is-invalid @enderror" @error('direction') aria-invalid="true" aria-describedby="direction-error" @enderror required>
                            <option value="increase" {{ $defaultDirection === 'increase' ? 'selected' : '' }}>{{ __('ui.forms.direction_increase') }}</option>
                            <option value="decrease" {{ $defaultDirection === 'decrease' ? 'selected' : '' }}>{{ __('ui.forms.direction_decrease') }}</option>
                        </select>
                        @error('direction')
                            <div id="direction-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="quantity" class="form-label">{{ __('ui.table.quantity') }}</label>
                        <input
                            id="quantity"
                            type="number"
                            name="quantity"
                            data-adjustment-quantity
                            value="{{ old('quantity', 1) }}"
                            min="1"
                            max="100000"
                            class="form-control @error('quantity') is-invalid @enderror"
                            @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror
                            required
                        >
                        @error('quantity')
                            <div id="quantity-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="adjustment-preview-box" data-adjustment-preview>
                    <div>
                        <span class="detail-meta-label">{{ __('ui.forms.current_stock') }}</span>
                        <div class="qty-cell" data-preview-current>-</div>
                    </div>
                    <div class="preview-arrow" aria-hidden="true">&rarr;</div>
                    <div>
                        <span class="detail-meta-label">{{ __('ui.forms.projected_stock') }}</span>
                        <div class="qty-cell" data-preview-after>-</div>
                    </div>
                </div>

                <div class="form-group mt-md">
                    <label for="reason" class="form-label">{{ __('ui.forms.reason') }}</label>
                    <input
                        id="reason"
                        type="text"
                        name="reason"
                        value="{{ old('reason') }}"
                        class="form-control @error('reason') is-invalid @enderror"
                        @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        placeholder="{{ __('ui.forms.reason_placeholder') }}"
                        required
                    >
                    @error('reason')
                        <div id="reason-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="action-row mt-lg">
                    <button type="submit" class="btn btn-primary">{{ __('ui.forms.apply_adjustment') }}</button>
                    <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary">{{ __('ui.actions.cancel') }}</a>
                </div>
            </x-section-card>
        </form>
    </div>
@endsection
