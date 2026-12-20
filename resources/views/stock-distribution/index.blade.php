@extends('layouts.app')

@section('title', __('ui.pages.stock_distribution_title'))
@section('page-title', __('ui.pages.stock_distribution_title'))
@section('page-subtitle', __('ui.pages.stock_distribution_subtitle'))

@section('content')
    <div class="kpi-strip" aria-label="{{ __('ui.pages.stock_distribution_title') }}">
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_distributions') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_distributions']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.in_transit') }}</div>
            <div class="kpi-strip-value priority-medium-value">{{ number_format($stats['in_transit_count']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.received') }}</div>
            <div class="kpi-strip-value qty-positive">{{ number_format($stats['received_count']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_units_sent') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_units_sent']) }}</div>
        </div>
    </div>

    <x-section-card :title="__('ui.forms.distribution_history')" :subtitle="__('ui.forms.distribution_history_sub')">
        <x-slot:actions>
            <a href="{{ route('stock-distribution.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.create_distribution') }}</a>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-distribution.index') }}" class="filter-form-wide">
            <div>
                <label for="source_store_id" class="form-label">{{ __('ui.filters.source_store') }}</label>
                <select id="source_store_id" name="source_store_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_sources') }}</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" {{ $filters['source_store_id'] === $store->id ? 'selected' : '' }}>
                            {{ $store->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="destination_store_id" class="form-label">{{ __('ui.filters.destination_store') }}</label>
                <select id="destination_store_id" name="destination_store_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_destinations') }}</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" {{ $filters['destination_store_id'] === $store->id ? 'selected' : '' }}>
                            {{ $store->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="form-label">{{ __('ui.filters.status') }}</label>
                <select id="status" name="status" class="form-control">
                    <option value="">{{ __('ui.filters.all_statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" {{ $filters['status'] === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="search" class="form-label">{{ __('ui.filters.search') }}</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    class="form-control"
                    placeholder="{{ __('ui.filters.search_ref_placeholder') }}"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['source_store_id'] || $filters['destination_store_id'] || $filters['status'] || $filters['search'])
                    <a href="{{ route('stock-distribution.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($distributions->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_distributions_title')"
                :message="__('ui.empty.no_distributions_message')"
            >
                <x-slot:action>
                    <a href="{{ route('stock-distribution.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.create_distribution') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.reference') }}</th>
                            <th>{{ __('ui.table.route') }}</th>
                            <th>{{ __('ui.table.sent_at') }}</th>
                            <th>{{ __('ui.table.items') }}</th>
                            <th>{{ __('ui.table.sent_received') }}</th>
                            <th>{{ __('ui.table.created_by') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                            <th>{{ __('ui.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($distributions as $distribution)
                            <tr>
                                <td><span class="sku-code">{{ $distribution->reference_number }}</span></td>
                                <td>
                                    <strong>{{ $distribution->sourceStore?->name }}</strong>
                                    <span class="inline-arrow" aria-hidden="true">&rarr;</span>
                                    <strong>{{ $distribution->destinationStore?->name }}</strong>
                                </td>
                                <td class="cell-nowrap">{{ $distribution->sent_at?->format('d M Y H:i') }}</td>
                                <td>{{ number_format((int) $distribution->items_count) }}</td>
                                <td class="qty-cell">
                                    {{ number_format((int) ($distribution->items_sum_quantity_sent ?? 0)) }}
                                    /
                                    @if ($distribution->isReceived())
                                        {{ number_format((int) ($distribution->items_sum_quantity_received ?? 0)) }}
                                    @else
                                        <span class="qty-zero">-</span>
                                    @endif
                                </td>
                                <td>{{ $distribution->creator?->name ?? '-' }}</td>
                                <td>
                                    <x-badge :variant="$distribution->status?->badgeVariant() ?? 'neutral'">
                                        {{ $distribution->status?->label() ?? '-' }}
                                    </x-badge>
                                </td>
                                <td>
                                    <a href="{{ route('stock-distribution.show', $distribution) }}" class="btn {{ $distribution->isInTransit() ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                                        {{ $distribution->isInTransit() ? __('ui.actions.confirm_view') : __('ui.actions.view') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $distributions->links() }}
        @endif
    </x-section-card>
@endsection
