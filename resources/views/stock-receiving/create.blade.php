@extends('layouts.app')

@section('title', 'Record Stock Receiving')
@section('page-title', 'Record Stock Receiving')
@section('page-subtitle', 'Add incoming sandal pairs into store inventory with full audit logging')

@section('content')
    @php
        $defaultStoreId = old('store_id', auth()->user()?->store_id ?? $stores->first()?->id);
        $defaultReceivedAt = old('received_at', now()->format('Y-m-d\TH:i'));
        $oldItems = old('items');
        $rows = is_array($oldItems) && count($oldItems) > 0
            ? array_values($oldItems)
            : [['product_variant_id' => '', 'quantity' => 1, 'notes' => '']];
    @endphp

    <form method="POST" action="{{ route('stock-receiving.store') }}">
        @csrf

        <x-section-card title="Batch Information" subtitle="Destination branch, receipt date, and optional supplier reference">
            <x-slot:actions>
                <a href="{{ route('stock-receiving.index') }}" class="btn btn-secondary btn-sm">Back to History</a>
            </x-slot:actions>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="store_id" class="form-label">Destination Store</label>
                    @if (auth()->user()?->isStoreScoped())
                        <input type="hidden" name="store_id" value="{{ auth()->user()->store_id }}">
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
                        <select id="store_id" name="store_id" class="form-control @error('store_id') is-invalid @enderror" required>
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
                    <label for="received_at" class="form-label">Received Date &amp; Time</label>
                    <input
                        id="received_at"
                        type="datetime-local"
                        name="received_at"
                        value="{{ $defaultReceivedAt }}"
                        class="form-control @error('received_at') is-invalid @enderror"
                        required
                    >
                    @error('received_at')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="source_note" class="form-label">Supplier / Source Note (optional)</label>
                    <input
                        id="source_note"
                        type="text"
                        name="source_note"
                        value="{{ old('source_note') }}"
                        class="form-control @error('source_note') is-invalid @enderror"
                        placeholder="e.g. Supplier Bandung Batch #14"
                    >
                    @error('source_note')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">Batch Notes (optional)</label>
                    <input
                        id="notes"
                        type="text"
                        name="notes"
                        value="{{ old('notes') }}"
                        class="form-control @error('notes') is-invalid @enderror"
                        placeholder="Delivery condition or invoice note"
                    >
                    @error('notes')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </x-section-card>

        <x-section-card title="Received Variants" subtitle="Add each unique sandal variant and quantity received in this delivery">
            <x-slot:actions>
                <button type="button" class="btn btn-secondary btn-sm" data-repeater-add>+ Add Variant Row</button>
            </x-slot:actions>

            @error('items')
                <div class="form-error" style="margin-bottom: 12px;">{{ $message }}</div>
            @enderror

            <div class="table-responsive" data-item-repeater="receiving">
                <table class="data-table line-items-table">
                    <thead>
                        <tr>
                            <th style="width: 48%;">Product Variant (SKU)</th>
                            <th style="width: 16%;">Quantity</th>
                            <th style="width: 26%;">Row Note (optional)</th>
                            <th style="width: 10%;">Action</th>
                        </tr>
                    </thead>
                    <tbody data-repeater-body>
                        @foreach ($rows as $index => $row)
                            <tr data-repeater-row>
                                <td>
                                    <label class="sr-only" for="rcv-variant-{{ $index }}">Product Variant</label>
                                    <select
                                        id="rcv-variant-{{ $index }}"
                                        name="items[{{ $index }}][product_variant_id]"
                                        data-field="product_variant_id"
                                        class="form-control @error('items.'.$index.'.product_variant_id') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">Select variant...</option>
                                        @foreach ($variants as $variant)
                                            <option
                                                value="{{ $variant->id }}"
                                                {{ (string) ($row['product_variant_id'] ?? '') === (string) $variant->id ? 'selected' : '' }}
                                            >
                                                {{ $variant->sku }} — {{ $variant->product?->name }} / {{ $variant->color?->name }} / {{ $variant->size?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('items.'.$index.'.product_variant_id')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <label class="sr-only" for="rcv-qty-{{ $index }}">Quantity</label>
                                    <input
                                        id="rcv-qty-{{ $index }}"
                                        type="number"
                                        name="items[{{ $index }}][quantity]"
                                        data-field="quantity"
                                        value="{{ $row['quantity'] ?? 1 }}"
                                        min="1"
                                        max="100000"
                                        class="form-control @error('items.'.$index.'.quantity') is-invalid @enderror"
                                        required
                                    >
                                    @error('items.'.$index.'.quantity')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <label class="sr-only" for="rcv-note-{{ $index }}">Note</label>
                                    <input
                                        id="rcv-note-{{ $index }}"
                                        type="text"
                                        name="items[{{ $index }}][notes]"
                                        data-field="notes"
                                        value="{{ $row['notes'] ?? '' }}"
                                        class="form-control @error('items.'.$index.'.notes') is-invalid @enderror"
                                        placeholder="Optional note"
                                    >
                                </td>
                                <td>
                                    <button type="button" class="btn btn-ghost btn-sm" data-repeater-remove>Remove</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <template id="receiving-row-template">
                <tr data-repeater-row>
                    <td>
                        <select
                            name="items[__INDEX__][product_variant_id]"
                            data-field="product_variant_id"
                            class="form-control"
                            required
                        >
                            <option value="">Select variant...</option>
                            @foreach ($variants as $variant)
                                <option value="{{ $variant->id }}">
                                    {{ $variant->sku }} — {{ $variant->product?->name }} / {{ $variant->color?->name }} / {{ $variant->size?->name }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <input
                            type="number"
                            name="items[__INDEX__][quantity]"
                            data-field="quantity"
                            value="1"
                            min="1"
                            max="100000"
                            class="form-control"
                            required
                        >
                    </td>
                    <td>
                        <input
                            type="text"
                            name="items[__INDEX__][notes]"
                            data-field="notes"
                            value=""
                            class="form-control"
                            placeholder="Optional note"
                        >
                    </td>
                    <td>
                        <button type="button" class="btn btn-ghost btn-sm" data-repeater-remove>Remove</button>
                    </td>
                </tr>
            </template>

            <div class="action-row" style="margin-top: 18px;">
                <button type="submit" class="btn btn-primary">Save Stock Receiving</button>
                <a href="{{ route('stock-receiving.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </x-section-card>
    </form>
@endsection
