@extends('layouts.app')

@section('title', $adjustment->reference_number.' | '.__('ui.pages.stock_adjustment_title'))
@section('page-title', $adjustment->reference_number)
@section('page-subtitle', 'Manual stock correction details and audit ledger entry')

@section('content')
    @php
        $variant = $adjustment->productVariant;
        $color = $variant?->color;
    @endphp

    <x-section-card title="Adjustment Summary" subtitle="Documented manual balance correction">
        <x-slot:actions>
            <div class="header-actions">
                <x-badge :variant="$adjustment->status?->badgeVariant() ?? 'neutral'">
                    {{ $adjustment->status?->label() ?? 'Unknown' }}
                </x-badge>
                <a href="{{ route('stock-adjustment.create') }}" class="btn btn-primary btn-sm">{{ __('ui.forms.new_adjustment') }}</a>
                <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.all_adjustments') }}</a>
            </div>
        </x-slot:actions>

        <div class="detail-meta-grid">
            <div class="detail-meta-item">
                <span class="detail-meta-label">Reference Number</span>
                <span class="detail-meta-value"><span class="sku-code">{{ $adjustment->reference_number }}</span></span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Store</span>
                <span class="detail-meta-value">{{ $adjustment->store?->name }} ({{ $adjustment->store?->code }})</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Adjusted At</span>
                <span class="detail-meta-value">{{ $adjustment->adjusted_at?->format('d M Y, H:i') }}</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Product Variant</span>
                <span class="detail-meta-value">
                    <span class="sku-code">{{ $variant?->sku }}</span>
                    {{ $variant?->product?->name }} / {{ $color?->name }} / {{ $variant?->size?->name }}
                </span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Quantity Change</span>
                <span class="detail-meta-value {{ $adjustment->quantity_change >= 0 ? 'qty-positive' : 'qty-negative' }}">
                    {{ number_format($adjustment->quantity_before) }} &rarr; {{ number_format($adjustment->quantity_after) }}
                    ({{ $adjustment->quantity_change >= 0 ? '+' : '' }}{{ number_format($adjustment->quantity_change) }})
                </span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Adjusted By</span>
                <span class="detail-meta-value">{{ $adjustment->adjuster?->name ?? '-' }}</span>
            </div>
        </div>

        <div class="detail-note">
            <strong>Reason:</strong> {{ $adjustment->reason }}
        </div>
    </x-section-card>

    <x-section-card :title="__('ui.forms.audit_trail_title')" subtitle="Immutable movement ledger entry linked to this adjustment">
        @if ($adjustment->movements->isEmpty())
            <x-empty-state
                title="No movements logged"
                message="No stock movement rows are attached to this adjustment."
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
                        @foreach ($adjustment->movements as $movement)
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
                                <td>{{ $movement->user?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-section-card>
@endsection
