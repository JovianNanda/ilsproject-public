@extends('layouts.app')

@section('title', $distribution->reference_number.' — Stock Distribution')
@section('page-title', $distribution->reference_number)
@section('page-subtitle', 'Inter-store transfer details, receipt confirmation, and audit trail')

@section('content')
    <x-section-card title="Distribution Summary" subtitle="Movement of sandal stock between physical branches">
        <x-slot:actions>
            <div class="header-actions">
                <x-badge :variant="$distribution->status?->badgeVariant() ?? 'neutral'">
                    {{ $distribution->status?->label() ?? 'Unknown' }}
                </x-badge>
                <a href="{{ route('stock-distribution.create') }}" class="btn btn-primary btn-sm">New Distribution</a>
                <a href="{{ route('stock-distribution.index') }}" class="btn btn-secondary btn-sm">All Distributions</a>
            </div>
        </x-slot:actions>

        <div class="detail-meta-grid">
            <div class="detail-meta-item">
                <span class="detail-meta-label">Reference Number</span>
                <span class="detail-meta-value"><span class="sku-code">{{ $distribution->reference_number }}</span></span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Transfer Route</span>
                <span class="detail-meta-value">
                    {{ $distribution->sourceStore?->name }} &rarr; {{ $distribution->destinationStore?->name }}
                </span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Sent At</span>
                <span class="detail-meta-value">{{ $distribution->sent_at?->format('d M Y, H:i') }}</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Dispatched By</span>
                <span class="detail-meta-value">{{ $distribution->creator?->name ?? '—' }}</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Received At</span>
                <span class="detail-meta-value">{{ $distribution->received_at?->format('d M Y, H:i') ?? 'Pending arrival' }}</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Confirmed By</span>
                <span class="detail-meta-value">{{ $distribution->confirmer?->name ?? '—' }}</span>
            </div>
        </div>

        @if ($distribution->notes)
            <div class="detail-note">
                <strong>Notes:</strong> {{ $distribution->notes }}
            </div>
        @endif
    </x-section-card>

    @if ($distribution->isInTransit() && auth()->user()?->canOperateStore($distribution->destination_store_id))
        <x-section-card title="Confirm Receipt at {{ $distribution->destinationStore?->name }}" subtitle="Verify physical quantities received on arrival; destination inventory will be incremented by these exact counts">
            <form method="POST" action="{{ route('stock-distribution.confirm', $distribution) }}">
                @csrf

                <div class="form-group" style="max-width: 300px;">
                    <label for="received_at" class="form-label">Receipt Date &amp; Time</label>
                    <input
                        id="received_at"
                        type="datetime-local"
                        name="received_at"
                        value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}"
                        class="form-control @error('received_at') is-invalid @enderror"
                    >
                    @error('received_at')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.table.sku') }}</th>
                                <th>{{ __('ui.table.model') }}</th>
                                <th>{{ __('ui.table.color') }}</th>
                                <th>{{ __('ui.table.size') }}</th>
                                <th>{{ __('ui.table.qty_sent') }}</th>
                                <th>{{ __('ui.table.qty_received') }}</th>
                                <th>{{ __('ui.table.discrepancy') }}</th>
                                <th>{{ __('ui.table.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($distribution->items as $index => $item)
                                @php
                                    $variant = $item->productVariant;
                                    $color = $variant?->color;
                                @endphp
                                <tr>
                                    <td>
                                        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                                        <span class="sku-code">{{ $variant?->sku }}</span>
                                    </td>
                                    <td><strong>{{ $variant?->product?->name }}</strong></td>
                                    <td><x-color-dot :hex="$color?->hex_code" :name="$color?->name ?? '-'" /></td>
                                    <td>{{ $variant?->size?->name }}</td>
                                    <td class="qty-cell">{{ number_format($item->quantity_sent) }}</td>
                                    <td>
                                        <label class="sr-only" for="recv-qty-{{ $item->id }}">Quantity received for {{ $variant?->sku }}</label>
                                        <input
                                            id="recv-qty-{{ $item->id }}"
                                            type="number"
                                            name="items[{{ $index }}][quantity_received]"
                                            value="{{ old('items.'.$index.'.quantity_received', $item->quantity_sent) }}"
                                            min="0"
                                            max="{{ $item->quantity_sent }}"
                                            data-recv-qty
                                            data-sent="{{ $item->quantity_sent }}"
                                            class="form-control form-control-compact @error('items.'.$index.'.quantity_received') is-invalid @enderror"
                                            required
                                        >
                                    </td>
                                    <td class="qty-cell diff-zero" data-recv-diff>0</td>
                                    <td>
                                        <label class="sr-only" for="recv-note-{{ $item->id }}">Note for {{ $variant?->sku }}</label>
                                        <input
                                            id="recv-note-{{ $item->id }}"
                                            type="text"
                                            name="items[{{ $index }}][notes]"
                                            value="{{ old('items.'.$index.'.notes', $item->notes) }}"
                                            class="form-control"
                                            placeholder="Optional discrepancy note"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="action-row" style="margin-top: 18px;">
                    <button type="submit" class="btn btn-primary">Confirm Receipt</button>
                </div>
            </form>

            @if (auth()->user()?->canOperateStore($distribution->source_store_id))
                <form
                    method="POST"
                    action="{{ route('stock-distribution.cancel', $distribution) }}"
                    style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border);"
                    data-confirm="{{ __('ui.confirm.cancel_distribution', ['reference' => $distribution->reference_number]) }}"
                >
                    @csrf
                    <div class="action-row">
                        <span style="font-size: 13px; color: var(--text-secondary);">Need to abort this shipment? Cancelling restores all sent quantities back to {{ $distribution->sourceStore?->name }}.</span>
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.actions.cancel_transfer') }}</button>
                    </div>
                </form>
            @endif
        </x-section-card>
    @else
        <x-section-card title="Transfer Line Items ({{ number_format($distribution->items->count()) }})" subtitle="{{ $distribution->isInTransit() ? 'Awaiting receipt confirmation from '.$distribution->destinationStore?->name.' staff' : 'Final sent and received quantities for this distribution' }}">
            @if ($distribution->isInTransit())
                <div class="detail-note" style="margin-top: 0; margin-bottom: 14px;">
                    <strong>In Transit:</strong> Awaiting receipt confirmation from <strong>{{ $distribution->destinationStore?->name }}</strong> staff or a multi-store supervisor.
                </div>
            @endif

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.sku') }}</th>
                            <th>{{ __('ui.table.model') }}</th>
                            <th>{{ __('ui.table.category') }}</th>
                            <th>{{ __('ui.table.color') }}</th>
                            <th>{{ __('ui.table.size') }}</th>
                            <th>{{ __('ui.table.qty_sent') }}</th>
                            <th>{{ __('ui.table.qty_received') }}</th>
                            <th>{{ __('ui.table.discrepancy') }}</th>
                            <th>{{ __('ui.table.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($distribution->items as $item)
                            @php
                                $variant = $item->productVariant;
                                $color = $variant?->color;
                            @endphp
                            <tr>
                                <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                <td><strong>{{ $variant?->product?->name }}</strong></td>
                                <td>{{ $variant?->product?->category?->name }}</td>
                                <td><x-color-dot :hex="$color?->hex_code" :name="$color?->name ?? '-'" /></td>
                                <td>{{ $variant?->size?->name }}</td>
                                <td class="qty-cell">{{ number_format($item->quantity_sent) }}</td>
                                <td class="qty-cell {{ $item->quantity_received !== null && $item->quantity_received < $item->quantity_sent ? 'qty-negative' : '' }}">
                                    {{ $item->quantity_received !== null ? number_format($item->quantity_received) : '—' }}
                                </td>
                                @php
                                    $itemDiff = $item->quantity_received !== null
                                        ? ($item->quantity_received - $item->quantity_sent)
                                        : null;
                                @endphp
                                <td class="qty-cell {{ $itemDiff !== null && $itemDiff < 0 ? 'qty-negative' : 'diff-zero' }}">
                                    @if ($itemDiff === null)
                                        —
                                    @elseif ($itemDiff === 0)
                                        0
                                    @else
                                        {{ number_format($itemDiff) }}
                                    @endif
                                </td>
                                <td>{{ $item->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($distribution->isInTransit() && auth()->user()?->canOperateStore($distribution->source_store_id))
                <form
                    method="POST"
                    action="{{ route('stock-distribution.cancel', $distribution) }}"
                    style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border);"
                    data-confirm="{{ __('ui.confirm.cancel_distribution', ['reference' => $distribution->reference_number]) }}"
                >
                    @csrf
                    <div class="action-row">
                        <span style="font-size: 13px; color: var(--text-secondary);">Need to abort this shipment? Cancelling restores all sent quantities back to {{ $distribution->sourceStore?->name }}.</span>
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.actions.cancel_transfer') }}</button>
                    </div>
                </form>
            @endif
        </x-section-card>
    @endif

    <x-section-card title="Audit Trail — Stock Movements" subtitle="Immutable movement entries across source and destination stores">
        @if ($distribution->movements->isEmpty())
            <x-empty-state
                title="No movements logged"
                message="No stock movement rows are attached to this distribution."
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Occurred At</th>
                            <th>Type</th>
                            <th>Store</th>
                            <th>SKU</th>
                            <th>Before</th>
                            <th>Change</th>
                            <th>After</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($distribution->movements as $movement)
                            <tr>
                                <td>{{ $movement->occurred_at?->format('d M Y, H:i') }}</td>
                                <td>
                                    <x-badge :variant="$movement->movementTypeBadge()">
                                        {{ $movement->movementTypeLabel() }}
                                    </x-badge>
                                </td>
                                <td>{{ $movement->store?->name }}</td>
                                <td><span class="sku-code">{{ $movement->productVariant?->sku }}</span></td>
                                <td class="qty-cell">{{ number_format($movement->quantity_before) }}</td>
                                <td class="qty-cell {{ $movement->quantity_change >= 0 ? 'qty-positive' : 'qty-negative' }}">
                                    {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}
                                </td>
                                <td class="qty-cell">{{ number_format($movement->quantity_after) }}</td>
                                <td>{{ $movement->user?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-section-card>
@endsection
