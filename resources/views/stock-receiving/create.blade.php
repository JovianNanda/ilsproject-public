@extends('layouts.app')

@section('title', __('ui.actions.record_receiving_full'))
@section('page-title', __('ui.actions.record_receiving_full'))
@section('page-subtitle', __('ui.pages.stock_receiving_subtitle'))

@section('content')
    @php
        $defaultStoreId = old('store_id', auth()->user()?->store_id ?? $stores->first()?->id);
        $defaultReceivedAt = old('received_at', now()->format('Y-m-d\TH:i'));
        $oldItems = old('items');
        $rows = is_array($oldItems) && count($oldItems) > 0
            ? array_values($oldItems)
            : [['product_variant_id' => '', 'quantity' => 1, 'notes' => '']];
    @endphp

    <form method="POST" action="{{ route('stock-receiving.store') }}" data-unit-label="{{ __('ui.js.pairs') }}">
        @csrf

        <x-section-card :title="__('ui.forms.batch_information')" :subtitle="__('ui.forms.batch_information_sub')">
            <x-slot:actions>
                <a href="{{ route('stock-receiving.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.back_to_history') }}</a>
            </x-slot:actions>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="store_id" class="form-label">{{ __('ui.forms.destination_store') }}</label>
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
                        <div class="form-hint">{{ __('ui.forms.locked_store_hint') }}</div>
                    @else
                        <select id="store_id" name="store_id" class="form-control @error('store_id') is-invalid @enderror" @error('store_id') aria-invalid="true" aria-describedby="store_id-error" @enderror required>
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
                    <label for="received_at" class="form-label">{{ __('ui.forms.received_at') }}</label>
                    <input
                        id="received_at"
                        type="datetime-local"
                        name="received_at"
                        value="{{ $defaultReceivedAt }}"
                        class="form-control @error('received_at') is-invalid @enderror"
                        @error('received_at') aria-invalid="true" aria-describedby="received_at-error" @enderror
                        required
                    >
                    @error('received_at')
                        <div id="received_at-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="source_note" class="form-label">{{ __('ui.forms.source_note') }}</label>
                    <input
                        id="source_note"
                        type="text"
                        name="source_note"
                        value="{{ old('source_note') }}"
                        class="form-control @error('source_note') is-invalid @enderror"
                        @error('source_note') aria-invalid="true" aria-describedby="source_note-error" @enderror
                        placeholder="{{ __('ui.forms.source_note_placeholder') }}"
                    >
                    @error('source_note')
                        <div id="source_note-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">{{ __('ui.forms.batch_notes') }}</label>
                    <input
                        id="notes"
                        type="text"
                        name="notes"
                        value="{{ old('notes') }}"
                        class="form-control @error('notes') is-invalid @enderror"
                        @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                        placeholder="{{ __('ui.forms.batch_notes_placeholder') }}"
                    >
                    @error('notes')
                        <div id="notes-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </x-section-card>

        <x-section-card :title="__('ui.forms.received_variants')" :subtitle="__('ui.forms.received_variants_sub')">
            <x-slot:actions>
                <button type="button" class="btn btn-secondary btn-sm" data-repeater-add>{{ __('ui.forms.add_variant_row') }}</button>
            </x-slot:actions>

            @error('items')
                <div class="form-error mb-sm">{{ $message }}</div>
            @enderror

            <div class="table-responsive" data-item-repeater="receiving">
                <table class="data-table line-items-table">
                    <thead>
                        <tr>
                            <th class="col-variant-wide">{{ __('ui.forms.product_variant_sku') }}</th>
                            <th class="col-qty">{{ __('ui.table.quantity') }}</th>
                            <th class="col-note-wide">{{ __('ui.forms.row_note') }}</th>
                            <th class="col-action">{{ __('ui.forms.action') }}</th>
                        </tr>
                    </thead>
                    <tbody data-repeater-body>
                        @foreach ($rows as $index => $row)
                            <tr data-repeater-row>
                                <td>
                                    <label class="sr-only" for="rcv-variant-{{ $index }}">{{ __('ui.forms.product_variant_sku') }}</label>
                                    <select
                                        id="rcv-variant-{{ $index }}"
                                        name="items[{{ $index }}][product_variant_id]"
                                        data-field="product_variant_id"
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
                                    <label class="sr-only" for="rcv-qty-{{ $index }}">{{ __('ui.table.quantity') }}</label>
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
                                    <label class="sr-only" for="rcv-note-{{ $index }}">{{ __('ui.forms.row_note') }}</label>
                                    <input
                                        id="rcv-note-{{ $index }}"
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

            <template id="receiving-row-template">
                <tr data-repeater-row>
                    <td>
                        <select
                            name="items[__INDEX__][product_variant_id]"
                            data-field="product_variant_id"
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
                            placeholder="{{ __('ui.forms.optional_note') }}"
                        >
                    </td>
                    <td>
                        <button type="button" class="btn btn-ghost btn-sm" data-repeater-remove>{{ __('ui.actions.remove') }}</button>
                    </td>
                </tr>
            </template>

            <div class="action-row mt-lg">
                <button type="submit" class="btn btn-primary">{{ __('ui.forms.save_receiving') }}</button>
                <a href="{{ route('stock-receiving.index') }}" class="btn btn-secondary">{{ __('ui.actions.cancel') }}</a>
            </div>
        </x-section-card>
    </form>
@endsection
