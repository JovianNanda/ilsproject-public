@extends('layouts.app')

@section('title', __('ui.pages.stock_adjustment_title'))
@section('page-title', __('ui.pages.stock_adjustment_title'))
@section('page-subtitle', __('ui.pages.stock_adjustment_subtitle'))

@section('content')
    <div class="stats-grid">
        <x-stat-card
            label="Total Adjustments"
            :value="number_format($stats['total_adjustments'])"
            hint="In current store scope"
        />
        <x-stat-card
            label="Units Added"
            :value="'+'.number_format($stats['units_added'])"
            hint="Cumulative positive corrections"
        />
        <x-stat-card
            label="Units Reduced"
            :value="'-'.number_format($stats['units_reduced'])"
            hint="Cumulative negative corrections"
        />
        <x-stat-card
            label="Adjustments This Month"
            :value="number_format($stats['adjustments_this_month'])"
            hint="Current calendar month"
        />
    </div>

    <x-section-card title="Adjustment History" subtitle="Manual inventory corrections with required reasons and movement ledger entries">
        <x-slot:actions>
            <a href="{{ route('stock-adjustment.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_adjustment') }}</a>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-adjustment.index') }}" class="filter-form-wide">
            <div>
                <label for="store_id" class="form-label">Store</label>
                <select id="store_id" name="store_id" class="form-control">
                    <option value="">All Stores</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" {{ $filters['store_id'] === $store->id ? 'selected' : '' }}>
                            {{ $store->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="direction" class="form-label">Direction</label>
                <select id="direction" name="direction" class="form-control">
                    <option value="all" {{ $filters['direction'] === 'all' ? 'selected' : '' }}>All Adjustments</option>
                    <option value="increase" {{ $filters['direction'] === 'increase' ? 'selected' : '' }}>Increase (+)</option>
                    <option value="decrease" {{ $filters['direction'] === 'decrease' ? 'selected' : '' }}>Decrease (-)</option>
                </select>
            </div>

            <div>
                <label for="date_from" class="form-label">Date From</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div>
                <label for="date_to" class="form-label">Date To</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div>
                <label for="search" class="form-label">Search Reference / SKU / Reason</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    class="form-control"
                    placeholder="e.g. ADJ-, OLIV, damaged"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                @if ($filters['store_id'] || $filters['direction'] !== 'all' || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-adjustment.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($adjustments->isEmpty())
            <x-empty-state
                title="No stock adjustments recorded"
                message="Record a manual stock adjustment whenever inventory must be corrected for damaged, missing, or miscounted items."
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Store</th>
                            <th>SKU</th>
                            <th>Model</th>
                            <th>Before &rarr; After</th>
                            <th>Change</th>
                            <th>Reason</th>
                            <th>Adjusted By</th>
                            <th>Adjusted At</th>
                            <th>Actions</th>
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
                                <td>{{ $adjustment->adjuster?->name ?? '—' }}</td>
                                <td>{{ $adjustment->adjusted_at?->format('d M Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('stock-adjustment.show', $adjustment) }}" class="btn btn-secondary btn-sm">View</a>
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
