@extends('layouts.app')

@section('title', __('ui.pages.stock_receiving_title'))
@section('page-title', __('ui.pages.stock_receiving_title'))
@section('page-subtitle', __('ui.pages.stock_receiving_subtitle'))

@section('content')
    <div class="kpi-strip" aria-label="{{ __('ui.pages.stock_receiving_title') }}">
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_receiving_batches') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_batches']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_units_received') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_units_received']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.batches_this_month') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['batches_this_month']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.branch_split') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['barito_units']) }} / {{ number_format($stats['kerobokan_units']) }}</div>
        </div>
    </div>

    <x-section-card :title="__('ui.forms.receiving_history')" :subtitle="__('ui.forms.receiving_history_sub')">
        <x-slot:actions>
            <a href="{{ route('stock-receiving.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_receiving_full') }}</a>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-receiving.index') }}" class="filter-form-wide">
            <div>
                <label for="store_id" class="form-label">{{ __('ui.filters.store') }}</label>
                <select id="store_id" name="store_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_stores') }}</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" {{ $filters['store_id'] === $store->id ? 'selected' : '' }}>
                            {{ $store->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from" class="form-label">{{ __('ui.filters.date_from') }}</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div>
                <label for="date_to" class="form-label">{{ __('ui.filters.date_to') }}</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div>
                <label for="search" class="form-label">{{ __('ui.filters.search') }}</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    class="form-control"
                    placeholder="e.g. RCV-20261219"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['store_id'] || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-receiving.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($receivings->isEmpty())
            <x-empty-state
                :title="__('ui.forms.no_receiving_title')"
                :message="__('ui.forms.no_receiving_message')"
            >
                <x-slot:action>
                    <a href="{{ route('stock-receiving.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_receiving_full') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.reference') }}</th>
                            <th>{{ __('ui.table.store') }}</th>
                            <th>{{ __('ui.forms.received_at') }}</th>
                            <th>{{ __('ui.forms.source_note') }}</th>
                            <th>{{ __('ui.table.items') }}</th>
                            <th>{{ __('ui.table.total_stock') }}</th>
                            <th>{{ __('ui.filters.recorded_by') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                            <th>{{ __('ui.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receivings as $receiving)
                            <tr>
                                <td><span class="sku-code">{{ $receiving->reference_number }}</span></td>
                                <td><strong>{{ $receiving->store?->name }}</strong></td>
                                <td class="cell-nowrap">{{ $receiving->received_at?->format('d M Y H:i') }}</td>
                                <td>{{ $receiving->source_note ?: '-' }}</td>
                                <td>{{ number_format((int) $receiving->items_count) }}</td>
                                <td class="qty-cell qty-positive">+{{ number_format((int) ($receiving->items_sum_quantity ?? 0)) }}</td>
                                <td>{{ $receiving->receiver?->name ?? '-' }}</td>
                                <td>
                                    <x-badge :variant="$receiving->status?->badgeVariant() ?? 'neutral'">
                                        {{ $receiving->status?->label() ?? '-' }}
                                    </x-badge>
                                </td>
                                <td>
                                    <a href="{{ route('stock-receiving.show', $receiving) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $receivings->links() }}
        @endif
    </x-section-card>
@endsection
