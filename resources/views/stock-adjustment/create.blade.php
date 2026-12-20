@extends('layouts.app')

@section('title', 'Record Stock Adjustment')
@section('page-title', 'Record Stock Adjustment')
@section('page-subtitle', 'Apply a documented positive or negative correction to a single store variant balance')

@section('content')
    @php
        $defaultStoreId = old('store_id', auth()->user()?->store_id ?? $stores->first()?->id);
        $defaultAdjustedAt = old('adjusted_at', now()->format('Y-m-d\TH:i'));
        $defaultDirection = old('direction', 'increase');
    @endphp

    <div class="placeholder-box">
        <form method="POST" action="{{ route('stock-adjustment.store') }}" data-adjustment-form>
            @csrf

            <script type="application/json" data-stock-map>@json($stockMap)</script>

            <x-section-card title="Manual Stock Correction" subtitle="Every adjustment requires a clear reason and cannot reduce stock below zero">
                <x-slot:actions>
                    <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary btn-sm">Back to Adjustments</a>
                </x-slot:actions>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="store_id" class="form-label">Store</label>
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
                            <div style="margin-top: 4px; font-size: 12px; color: var(--text-muted);">Locked to your assigned store.</div>
                        @else
                            <select id="store_id" name="store_id" data-source-store class="form-control @error('store_id') is-invalid @enderror" required>
                                <option value="">Select store</option>
                                @foreach ($stores as $store)
                                    <option value="{{ $store->id }}" {{ (string) $defaultStoreId === (string) $store->id ? 'selected' : '' }}>
                                        {{ $store->name }} ({{ $store->code }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('store_id')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="adjusted_at" class="form-label">Adjustment Date &amp; Time</label>
                        <input
                            id="adjusted_at"
                            type="datetime-local"
                            name="adjusted_at"
                            value="{{ $defaultAdjustedAt }}"
                            class="form-control @error('adjusted_at') is-invalid @enderror"
                            required
                        >
                        @error('adjusted_at')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="product_variant_id" class="form-label">Product Variant (SKU)</label>
                    <select id="product_variant_id" name="product_variant_id" data-variant-select class="form-control @error('product_variant_id') is-invalid @enderror" required>
                        <option value="">Select variant...</option>
                        @foreach ($variants as $variant)
                            <option
                                value="{{ $variant->id }}"
                                {{ (string) old('product_variant_id') === (string) $variant->id ? 'selected' : '' }}
                            >
                                {{ $variant->sku }} — {{ $variant->product?->name }} / {{ $variant->color?->name }} / {{ $variant->size?->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_variant_id')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="direction" class="form-label">Adjustment Direction</label>
                        <select id="direction" name="direction" data-adjustment-direction class="form-control @error('direction') is-invalid @enderror" required>
                            <option value="increase" {{ $defaultDirection === 'increase' ? 'selected' : '' }}>Increase Stock (+)</option>
                            <option value="decrease" {{ $defaultDirection === 'decrease' ? 'selected' : '' }}>Decrease Stock (-)</option>
                        </select>
                        @error('direction')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input
                            id="quantity"
                            type="number"
                            name="quantity"
                            data-adjustment-quantity
                            value="{{ old('quantity', 1) }}"
                            min="1"
                            max="100000"
                            class="form-control @error('quantity') is-invalid @enderror"
                            required
                        >
                        @error('quantity')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="adjustment-preview-box" data-adjustment-preview>
                    <div>
                        <span class="detail-meta-label">Current Stock</span>
                        <div class="qty-cell" data-preview-current>—</div>
                    </div>
                    <div style="font-size: 18px; color: var(--text-muted);">&rarr;</div>
                    <div>
                        <span class="detail-meta-label">Projected After Adjustment</span>
                        <div class="qty-cell" data-preview-after>—</div>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 16px;">
                    <label for="reason" class="form-label">Reason for Adjustment</label>
                    <input
                        id="reason"
                        type="text"
                        name="reason"
                        value="{{ old('reason') }}"
                        class="form-control @error('reason') is-invalid @enderror"
                        placeholder="e.g. Damaged display pair, found extra pair in storage"
                        required
                    >
                    @error('reason')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="action-row" style="margin-top: 18px;">
                    <button type="submit" class="btn btn-primary">Apply Stock Adjustment</button>
                    <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </x-section-card>
        </form>
    </div>
@endsection
