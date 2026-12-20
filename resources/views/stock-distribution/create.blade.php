@extends('layouts.app')

@section('title', __('ui.actions.create_distribution'))
@section('page-title', __('ui.actions.create_distribution'))
@section('page-subtitle', __('ui.pages.stock_distribution_subtitle'))

@section('content')
    @php
        $userStoreId = auth()->user()?->store_id;
        $prefillData = $prefill ?? null;
        $fallbackSource = $userStoreId ?? ($prefillData['source_store_id'] ?? $stores->first()?->id);
        $fallbackDestination = $prefillData['destination_store_id']
            ?? $stores->first(fn ($store) => (string) $store->id !== (string) $fallbackSource)?->id
            ?? $stores->last()?->id;
        $defaultSourceId = old('source_store_id', $fallbackSource);
        $defaultDestinationId = old('destination_store_id', $fallbackDestination);
        $defaultSentAt = old('sent_at', now()->format('Y-m-d\TH:i'));
        $defaultNotes = old('notes', $prefillData['notes'] ?? '');
        $oldItems = old('items');
        if (is_array($oldItems) && count($oldItems) > 0) {
            $rows = array_values($oldItems);
        } elseif (! empty($prefillData['items'])) {
            $rows = array_values($prefillData['items']);
        } else {
            $rows = [['product_variant_id' => '', 'quantity_sent' => 1, 'notes' => '']];
        }
    @endphp

    @if ($prefillData && ! empty($prefillData['reference_number']))
        <x-alert type="info" :dismissible="true">
            {{ __('ui.messages.distribution_prefill_banner', ['reference' => $prefillData['reference_number']]) }}
        </x-alert>
    @endif

    <form method="POST" action="{{ route('stock-distribution.store') }}" data-distribution-form data-unit-label="{{ __('ui.js.pairs') }}">
        @csrf

        <script type="application/json" data-stock-map>@json($stockMap)</script>

        <x-section-card :title="__('ui.forms.transfer_info')" :subtitle="__('ui.forms.transfer_info_sub')">
            <x-slot:actions>
                <a href="{{ route('stock-distribution.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.back_to_distributions') }}</a>
            </x-slot:actions>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="source_store_id" class="form-label">{{ __('ui.forms.source_sending') }}</label>
                    @if (auth()->user()?->isStoreScoped())
                        <input type="hidden" name="source_store_id" value="{{ auth()->user()->store_id }}" data-source-store>
                        <input
                            id="source_store_id"
                            type="text"
                            class="form-control"
                            value="{{ auth()->user()->store?->name }} ({{ auth()->user()->store?->code }})"
                            readonly
                            disabled
                        >
                        <div class="form-hint">{{ __('ui.forms.locked_dispatch_hint') }}</div>
                    @else
                        <select id="source_store_id" name="source_store_id" data-source-store class="form-control @error('source_store_id') is-invalid @enderror" @error('source_store_id') aria-invalid="true" aria-describedby="source_store_id-error" @enderror required>
                            <option value="">{{ __('ui.forms.select_store') }}</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" {{ (string) $defaultSourceId === (string) $store->id ? 'selected' : '' }}>
                                    {{ $store->name }} ({{ $store->code }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @error('source_store_id')
                        <div id="source_store_id-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="destination_store_id" class="form-label">{{ __('ui.forms.destination_receiving') }}</label>
                    <select id="destination_store_id" name="destination_store_id" class="form-control @error('destination_store_id') is-invalid @enderror" @error('destination_store_id') aria-invalid="true" aria-describedby="destination_store_id-error" @enderror required>
                        <option value="">{{ __('ui.forms.select_store') }}</option>
                        @foreach ($stores as $store)
                            @if (! auth()->user()?->isStoreScoped() || (int) $store->id !== (int) auth()->user()->store_id)
                                <option value="{{ $store->id }}" {{ (string) $defaultDestinationId === (string) $store->id ? 'selected' : '' }}>
                                    {{ $store->name }} ({{ $store->code }})
                                </option>
                            @endif
                        @endforeach
                    </select>
                    @error('destination_store_id')
                        <div id="destination_store_id-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="sent_at" class="form-label">{{ __('ui.forms.dispatched_at') }}</label>
                    <input
                        id="sent_at"
                        type="datetime-local"
                        name="sent_at"
                        value="{{ $defaultSentAt }}"
                        class="form-control @error('sent_at') is-invalid @enderror"
                        @error('sent_at') aria-invalid="true" aria-describedby="sent_at-error" @enderror
                        required
                    >
                    @error('sent_at')
                        <div id="sent_at-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">{{ __('ui.forms.transfer_notes') }}</label>
                    <input
                        id="notes"
                        type="text"
                        name="notes"
                        value="{{ $defaultNotes }}"
                        class="form-control @error('notes') is-invalid @enderror"
                        @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                        placeholder="{{ __('ui.forms.transfer_notes_placeholder') }}"
                    >
                    @error('notes')
                        <div id="notes-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </x-section-card>

        <x-section-card :title="__('ui.forms.transfer_items')" :subtitle="__('ui.forms.transfer_items_sub')">
            <x-slot:actions>
                <button type="button" class="btn btn-secondary btn-sm" data-repeater-add>{{ __('ui.forms.add_variant_row') }}</button>
            </x-slot:actions>

            @error('items')
                <div class="form-error mb-sm">{{ $message }}</div>
            @enderror

            <div class="table-responsive" data-item-repeater="distribution">
                <table class="data-table line-items-table">
                    <thead>
                        <tr>
                            <th class="col-variant">{{ __('ui.forms.product_variant_sku') }}</th>
                            <th class="col-hint">{{ __('ui.forms.available') }}</th>
                            <th class="col-qty">{{ __('ui.table.qty_sent') }}</th>
                            <th class="col-note">{{ __('ui.forms.row_note') }}</th>
                            <th class="col-action">{{ __('ui.forms.action') }}</th>
                        </tr>
                    </thead>
                    <tbody data-repeater-body>
                        @foreach ($rows as $index => $row)
                            <tr data-repeater-row>
                                <td>
                                    <label class="sr-only" for="dst-variant-{{ $index }}">{{ __('ui.forms.product_variant_sku') }}</label>
                                    <select
                                        id="dst-variant-{{ $index }}"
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
                                    <span class="stock-hint" data-stock-hint>-</span>
                                </td>
                                <td>
                                    <label class="sr-only" for="dst-qty-{{ $index }}">{{ __('ui.table.qty_sent') }}</label>
                                    <input
                                        id="dst-qty-{{ $index }}"
                                        type="number"
                                        name="items[{{ $index }}][quantity_sent]"
                                        data-field="quantity_sent"
                                        value="{{ $row['quantity_sent'] ?? 1 }}"
                                        min="1"
                                        max="100000"
                                        class="form-control @error('items.'.$index.'.quantity_sent') is-invalid @enderror"
                                        required
                                    >
                                    @error('items.'.$index.'.quantity_sent')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <label class="sr-only" for="dst-note-{{ $index }}">{{ __('ui.forms.row_note') }}</label>
                                    <input
                                        id="dst-note-{{ $index }}"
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

            <template id="distribution-row-template">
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
                        <span class="stock-hint" data-stock-hint>-</span>
                    </td>
                    <td>
                        <input
                            type="number"
                            name="items[__INDEX__][quantity_sent]"
                            data-field="quantity_sent"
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
                <button type="submit" class="btn btn-primary">{{ __('ui.forms.dispatch_distribution') }}</button>
                <a href="{{ route('stock-distribution.index') }}" class="btn btn-secondary">{{ __('ui.actions.cancel') }}</a>
            </div>
        </x-section-card>
    </form>
@endsection
