@extends('layouts.app')

@section('title', __('ui.pages.stock_adjustment_title'))
@section('page-title', __('ui.pages.stock_adjustment_title'))
@section('page-subtitle', __('ui.pages.stock_adjustment_subtitle'))

@section('content')
    <div class="kpi-strip" aria-label="{{ __('ui.pages.stock_adjustment_title') }}">
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_adjustments') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_adjustments']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.units_added') }}</div>
            <div class="kpi-strip-value qty-positive">+{{ number_format($stats['units_added']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.units_reduced') }}</div>
            <div class="kpi-strip-value qty-negative">-{{ number_format($stats['units_reduced']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.adjustments_this_month') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['adjustments_this_month']) }}</div>
        </div>
    </div>

    <x-section-card :title="__('ui.forms.adjustment_history')" :subtitle="__('ui.forms.adjustment_history_sub')">
        <x-slot:actions>
            <a href="{{ route('stock-adjustment.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_adjustment') }}</a>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-adjustment.index') }}" class="filter-form-wide">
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
                <label for="direction" class="form-label">{{ __('ui.forms.direction') }}</label>
                <select id="direction" name="direction" class="form-control">
                    <option value="all" {{ $filters['direction'] === 'all' ? 'selected' : '' }}>{{ __('ui.forms.direction_all') }}</option>
                    <option value="increase" {{ $filters['direction'] === 'increase' ? 'selected' : '' }}>{{ __('ui.forms.direction_increase') }}</option>
                    <option value="decrease" {{ $filters['direction'] === 'decrease' ? 'selected' : '' }}>{{ __('ui.forms.direction_decrease') }}</option>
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
                    placeholder="e.g. ADJ-, OLIV"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['store_id'] || $filters['direction'] !== 'all' || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($adjustments->isEmpty())
            <x-empty-state
                :title="__('ui.forms.no_adjustments_title')"
                :message="__('ui.forms.no_adjustments_message')"
            >
                <x-slot:action>
                    <a href="{{ route('stock-adjustment.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_adjustment') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.reference') }}</th>
                            <th>{{ __('ui.table.store') }}</th>
                            <th>{{ __('ui.table.sku') }}</th>
                            <th>{{ __('ui.table.model') }}</th>
                            <th>{{ __('ui.table.before') }} &rarr; {{ __('ui.table.after') }}</th>
                            <th>{{ __('ui.table.change') }}</th>
                            <th>{{ __('ui.forms.reason') }}</th>
                            <th>{{ __('ui.filters.recorded_by') }}</th>
                            <th>{{ __('ui.table.occurred_at') }}</th>
                            <th>{{ __('ui.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adjustments as $adjustment)
                            <tr>
                                <td><span class="sku-code">{{ $adjustment->reference_number }}</span></td>
                                <td><strong>{{ $adjustment->store?->name }}</strong></td>
                                <td><span class="sku-code">{{ $adjustment->productVariant?->sku }}</span></td>
                                <td>{{ $adjustment->productVariant?->product?->name }}</td>
                                <td class="qty-cell">{{ number_format($adjustment->quantity_before) }} &rarr; {{ number_format($adjustment->quantity_after) }}</td>
                                <td class="qty-cell {{ $adjustment->quantity_change >= 0 ? 'qty-positive' : 'qty-negative' }}">
                                    {{ $adjustment->quantity_change >= 0 ? '+' : '' }}{{ number_format($adjustment->quantity_change) }}
                                </td>
                                <td>{{ $adjustment->reason }}</td>
                                <td>{{ $adjustment->adjuster?->name ?? '-' }}</td>
                                <td class="cell-nowrap">{{ $adjustment->adjusted_at?->format('d M Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('stock-adjustment.show', $adjustment) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $adjustments->links() }}
        @endif
    </x-section-card>
@endsection
