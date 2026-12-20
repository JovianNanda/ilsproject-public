@extends('layouts.app')

@section('title', $opname->reference_number.' | '.__('ui.pages.stock_opname_title'))
@section('page-title', $opname->reference_number)
@section('page-subtitle', 'Physical count discrepancy review and stock reconciliation audit trail')

@section('content')
    @php
        $discrepancyCount = $opname->items->where('difference', '!=', 0)->count();
    @endphp

    <x-section-card title="Session Summary" subtitle="Physical shelf count session details">
        <x-slot:actions>
            <div class="header-actions">
                <x-badge :variant="$opname->status?->badgeVariant() ?? 'neutral'">
                    {{ $opname->status?->label() ?? 'Unknown' }}
                </x-badge>
                <a href="{{ route('stock-opname.pdf', $opname) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.download_pdf') }}</a>
                <a href="{{ route('stock-opname.create') }}" class="btn btn-primary btn-sm">{{ __('ui.forms.new_opname_short') }}</a>
                <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.all_sessions') }}</a>
            </div>
        </x-slot:actions>

        <div class="detail-meta-grid">
            <div class="detail-meta-item">
                <span class="detail-meta-label">Reference Number</span>
                <span class="detail-meta-value"><span class="sku-code">{{ $opname->reference_number }}</span></span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Store</span>
                <span class="detail-meta-value">{{ $opname->store?->name }} ({{ $opname->store?->code }})</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Opname Date</span>
                <span class="detail-meta-value">{{ $opname->opname_date?->format('d M Y') }}</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Conducted By</span>
                <span class="detail-meta-value">{{ $opname->conductor?->name ?? '-' }}</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Items Counted</span>
                <span class="detail-meta-value">{{ number_format($opname->items->count()) }} variants</span>
            </div>
            <div class="detail-meta-item">
                <span class="detail-meta-label">Discrepancies</span>
                <span class="detail-meta-value {{ $discrepancyCount > 0 ? 'qty-negative' : 'diff-zero' }}">
                    {{ number_format($discrepancyCount) }} variant(s)
                </span>
            </div>
        </div>

        @if ($opname->notes)
            <div class="detail-note">
                <strong>Notes:</strong> {{ $opname->notes }}
            </div>
        @endif

        @if ($opname->isDraft())
            @if (auth()->user()?->canOperateStore($opname->store_id))
                <div class="detail-note draft-banner">
                    <span>
                        <strong>Draft Review:</strong> Finalizing will reconcile inventory balances to the physical counts below. Only items with a non-zero difference will create <code>opname</code> stock movements.
                    </span>
                    <div class="action-row">
                        <form
                            method="POST"
                            action="{{ route('stock-opname.finalize', $opname) }}"
                            data-confirm="{{ __('ui.confirm.finalize_opname', ['reference' => $opname->reference_number]) }}"
                        >
                            @csrf
                            <button type="submit" class="btn btn-primary">{{ __('ui.forms.finalize_reconcile') }}</button>
                        </form>
                        <form
                            method="POST"
                            action="{{ route('stock-opname.cancel', $opname) }}"
                            data-confirm="{{ __('ui.confirm.cancel_opname', ['reference' => $opname->reference_number]) }}"
                        >
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.forms.cancel_draft') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="detail-note">
                    <strong>Draft Review (Read-Only):</strong> Only <strong>{{ $opname->store?->name }}</strong> staff or a multi-store supervisor can finalize or cancel this opname session.
                </div>
            @endif
        @endif
    </x-section-card>

    <x-section-card title="Discrepancy Review ({{ number_format($opname->items->count()) }})" subtitle="Comparison of system stock quantities against counted physical quantities">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Model</th>
                        <th>Category</th>
                        <th>Color</th>
                        <th>Size</th>
                        <th>System Qty</th>
                        <th>Physical Qty</th>
                        <th>Difference</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($opname->items as $item)
                        @php
                            $variant = $item->productVariant;
                            $color = $variant?->color;
                            $diffClass = $item->difference > 0 ? 'qty-positive' : ($item->difference < 0 ? 'qty-negative' : 'diff-zero');
                            $diffBadge = $item->difference > 0 ? 'success' : ($item->difference < 0 ? 'danger' : 'neutral');
                        @endphp
                        <tr>
                            <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                            <td><strong>{{ $variant?->product?->name }}</strong></td>
                            <td>{{ $variant?->product?->category?->name }}</td>
                            <td><x-color-dot :hex="$color?->hex_code" :name="$color?->name ?? '-'" /></td>
                            <td>{{ $variant?->size?->name }}</td>
                            <td class="qty-cell">{{ number_format($item->system_quantity) }}</td>
                            <td class="qty-cell">{{ number_format($item->physical_quantity) }}</td>
                            <td>
                                <x-badge :variant="$diffBadge">
                                    {{ $item->difference > 0 ? '+' : '' }}{{ number_format($item->difference) }}
                                </x-badge>
                            </td>
                            <td>{{ $item->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-section-card>

    <x-section-card :title="__('ui.forms.audit_trail_title')" subtitle="Opname reconciliation movements generated when this session was finalized">
        @if ($opname->movements->isEmpty())
            <x-empty-state
                title="No movements logged"
                message="{{ $opname->isDraft() ? 'Draft opname sessions do not modify inventory until finalized.' : 'No stock discrepancies required movement entries for this session.' }}"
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
                        @foreach ($opname->movements as $movement)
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
