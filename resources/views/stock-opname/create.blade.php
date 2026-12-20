@extends('layouts.app')

@section('title', __('ui.actions.new_opname'))
@section('page-title', __('ui.actions.new_opname'))
@section('page-subtitle', __('ui.pages.stock_opname_subtitle'))

@section('content')
    @php
        $defaultStoreId = old('store_id', auth()->user()?->store_id ?? $stores->first()?->id);
        $defaultOpnameDate = old('opname_date', now()->toDateString());
        $oldItems = old('items');
        $rows = is_array($oldItems) && count($oldItems) > 0
            ? array_values($oldItems)
            : [['product_variant_id' => '', 'physical_quantity' => 0, 'notes' => '']];
    @endphp

    <form method="POST" action="{{ route('stock-opname.store') }}" data-opname-form data-unit-label="{{ __('ui.js.pairs') }}">
        @csrf

        <script type="application/json" data-stock-map>@json($stockMap)</script>

        <x-section-card :title="__('ui.forms.session_information')" :subtitle="__('ui.forms.session_information_sub')">
            <x-slot:actions>
                <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.back_to_opname') }}</a>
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
                    <label for="opname_date" class="form-label">{{ __('ui.forms.opname_date') }}</label>
                    <input
                        id="opname_date"
                        type="date"
                        name="opname_date"
                        value="{{ $defaultOpnameDate }}"
                        class="form-control @error('opname_date') is-invalid @enderror"
                        @error('opname_date') aria-invalid="true" aria-describedby="opname_date-error" @enderror
                        required
                    >
                    @error('opname_date')
                        <div id="opname_date-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="notes" class="form-label">{{ __('ui.forms.session_notes') }}</label>
                <input
                    id="notes"
                    type="text"
                    name="notes"
                    value="{{ old('notes') }}"
                    class="form-control @error('notes') is-invalid @enderror"
                    @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                    placeholder="{{ __('ui.forms.session_notes_placeholder') }}"
                >
                @error('notes')
                    <div id="notes-error" class="form-error">{{ $message }}</div>
                @enderror
            </div>
        </x-section-card>

        <x-section-card :title="__('ui.forms.counted_variants')" :subtitle="__('ui.forms.counted_variants_sub')">
            <x-slot:actions>
                <button type="button" class="btn btn-secondary btn-sm" data-repeater-add>{{ __('ui.forms.add_variant_row') }}</button>
            </x-slot:actions>

            @error('items')
                <div class="form-error mb-sm">{{ $message }}</div>
            @enderror

            <div class="table-responsive" data-item-repeater="opname">
                <table class="data-table line-items-table">
                    <thead>
                        <tr>
                            <th class="col-variant-opname">{{ __('ui.forms.product_variant_sku') }}</th>
                            <th class="col-hint">{{ __('ui.forms.system_qty') }}</th>
                            <th class="col-qty">{{ __('ui.forms.physical_qty') }}</th>
                            <th class="col-hint">{{ __('ui.forms.difference') }}</th>
                            <th class="col-note">{{ __('ui.forms.row_note') }}</th>
                            <th class="col-action">{{ __('ui.forms.action') }}</th>
                        </tr>
                    </thead>
                    <tbody data-repeater-body>
                        @foreach ($rows as $index => $row)
                            <tr data-repeater-row>
                                <td>
                                    <label class="sr-only" for="opn-variant-{{ $index }}">{{ __('ui.forms.product_variant_sku') }}</label>
                                    <select
                                        id="opn-variant-{{ $index }}"
                                        name="items[{{ $index }}][product_variant_id]"
                                        data-field="product_variant_id"
                                        data-variant-select
                                        class="form-control @error('items.'.$index.'.product_variant_id') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">{{ __('ui.forms.select_variant') }}</option>
                                        @foreach ($variants as $variant)
                                            <option
                                                value="{{ $variant->id }}"
                                                {{ (string) ($row['product_variant_id'] ?? '') === (string) $variant->id ? 'selected' : '' }}
                                            >
                                                {{ $variant->sku }} | {{ $variant->product?->name }} / {{ $variant->color?->name }} / {{ $variant->size?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('items.'.$index.'.product_variant_id')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <span class="stock-hint" data-system-hint>-</span>
                                </td>
                                <td>
                                    <label class="sr-only" for="opn-qty-{{ $index }}">{{ __('ui.forms.physical_qty') }}</label>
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
                                    <span class="stock-hint" data-diff-hint>-</span>
                                </td>
                                <td>
                                    <label class="sr-only" for="opn-note-{{ $index }}">{{ __('ui.forms.row_note') }}</label>
                                    <input
                                        id="opn-note-{{ $index }}"
                                        type="text"
                                        name="items[{{ $index }}][notes]"
                                        data-field="notes"
                                        value="{{ $row['notes'] ?? '' }}"
                                        class="form-control @error('items.'.$index.'.notes') is-invalid @enderror"
                                        placeholder="{{ __('ui.forms.optional_note') }}"
                                    >
                                </td>
                                <td>
                                    <button type="button" class="btn btn-ghost btn-sm" data-repeater-remove>{{ __('ui.actions.remove') }}</button>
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
                            <option value="">{{ __('ui.forms.select_variant') }}</option>
                            @foreach ($variants as $variant)
                                <option value="{{ $variant->id }}">
                                    {{ $variant->sku }} | {{ $variant->product?->name }} / {{ $variant->color?->name }} / {{ $variant->size?->name }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <span class="stock-hint" data-system-hint>-</span>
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
                        <span class="stock-hint" data-diff-hint>-</span>
                    </td>
                    <td>
                        <input
                            type="text"
                            name="items[__INDEX__][notes]"
                            data-field="notes"
                            value=""
                            class="form-control"
                            placeholder="{{ __('ui.forms.optional_note') }}"
                        >
                    </td>
                    <td>
                        <button type="button" class="btn btn-ghost btn-sm" data-repeater-remove>{{ __('ui.actions.remove') }}</button>
                    </td>
                </tr>
            </template>

            <div class="action-row mt-lg">
                <button type="submit" class="btn btn-primary">{{ __('ui.forms.save_draft_opname') }}</button>
                <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary">{{ __('ui.actions.cancel') }}</a>
            </div>
        </x-section-card>
    </form>
@endsection
