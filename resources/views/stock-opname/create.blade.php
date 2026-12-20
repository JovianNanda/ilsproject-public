@extends('layouts.app')

@section('title', 'New Stock Opname')
@section('page-title', 'New Stock Opname')
@section('page-subtitle', 'Record physical shelf counts as a draft for discrepancy review before reconciling inventory')

@section('content')
    @php
        $defaultStoreId = old('store_id', auth()->user()?->store_id ?? $stores->first()?->id);
        $defaultOpnameDate = old('opname_date', now()->toDateString());
        $oldItems = old('items');
        $rows = is_array($oldItems) && count($oldItems) > 0
            ? array_values($oldItems)
            : [['product_variant_id' => '', 'physical_quantity' => 0, 'notes' => '']];
    @endphp

    <form method="POST" action="{{ route('stock-opname.store') }}" data-opname-form>
        @csrf

        <script type="application/json" data-stock-map>@json($stockMap)</script>

        <x-section-card title="Session Information" subtitle="Select the store and date of this physical stock count">
            <x-slot:actions>
                <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary btn-sm">Back to Opname List</a>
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
                    <label for="opname_date" class="form-label">Opname Date</label>
                    <input
                        id="opname_date"
                        type="date"
                        name="opname_date"
                        value="{{ $defaultOpnameDate }}"
                        class="form-control @error('opname_date') is-invalid @enderror"
                        required
                    >
                    @error('opname_date')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="notes" class="form-label">Session Notes (optional)</label>
                <input
                    id="notes"
                    type="text"
                    name="notes"
                    value="{{ old('notes') }}"
                    class="form-control @error('notes') is-invalid @enderror"
                    placeholder="e.g. Monthly display & backroom count"
                >
                @error('notes')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>
        </x-section-card>

        <x-section-card title="Counted Variants" subtitle="System quantities are snapshotted when saved as a draft; stock balances only change once finalized">
            <x-slot:actions>
                <button type="button" class="btn btn-secondary btn-sm" data-repeater-add>+ Add Variant Row</button>
            </x-slot:actions>

            @error('items')
                <div class="form-error" style="margin-bottom: 12px;">{{ $message }}</div>
            @enderror

            <div class="table-responsive" data-item-repeater="opname">
                <table class="data-table line-items-table">
                    <thead>
                        <tr>
                            <th style="width: 38%;">Product Variant (SKU)</th>
                            <th style="width: 11%;">System Qty</th>
                            <th style="width: 13%;">Physical Qty</th>
                            <th style="width: 11%;">Difference</th>
                            <th style="width: 19%;">Row Note</th>
                            <th style="width: 8%;">Action</th>
                        </tr>
                    </thead>
                    <tbody data-repeater-body>
                        @foreach ($rows as $index => $row)
                            <tr data-repeater-row>
                                <td>
                                    <label class="sr-only" for="opn-variant-{{ $index }}">Product Variant</label>
                                    <select
                                        id="opn-variant-{{ $index }}"
                                        name="items[{{ $index }}][product_variant_id]"
                                        data-field="product_variant_id"
                                        data-variant-select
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
                                    <span class="stock-hint" data-system-hint>—</span>
                                </td>
                                <td>
                                    <label class="sr-only" for="opn-qty-{{ $index }}">Physical Quantity</label>
                                    <input
                                        id="opn-qty-{{ $index }}"
                                        type="number"
                                        name="items[{{ $index }}][physical_quantity]"
                                        data-field="physical_quantity"
                                        data-physical-input
                                        value="{{ $row['physical_quantity'] ?? 0 }}"
                                        min="0"
                                        max="100000"
                                        class="form-control @error('items.'.$index.'.physical_quantity') is-invalid @enderror"
                                        required
                                    >
                                    @error('items.'.$index.'.physical_quantity')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <span class="stock-hint" data-diff-hint>—</span>
                                </td>
                                <td>
                                    <label class="sr-only" for="opn-note-{{ $index }}">Note</label>
                                    <input
                                        id="opn-note-{{ $index }}"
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

            <template id="opname-row-template">
                <tr data-repeater-row>
                    <td>
                        <select
                            name="items[__INDEX__][product_variant_id]"
                            data-field="product_variant_id"
                            data-variant-select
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
                        <span class="stock-hint" data-system-hint>—</span>
                    </td>
                    <td>
                        <input
                            type="number"
                            name="items[__INDEX__][physical_quantity]"
                            data-field="physical_quantity"
                            data-physical-input
                            value="0"
                            min="0"
                            max="100000"
                            class="form-control"
                            required
                        >
                    </td>
                    <td>
                        <span class="stock-hint" data-diff-hint>—</span>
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
                <button type="submit" class="btn btn-primary">Save Draft Opname</button>
                <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </x-section-card>
    </form>
@endsection
