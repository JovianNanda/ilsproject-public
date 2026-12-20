@extends('layouts.app')

@section('title', __('ui.pages.stock_receiving_title'))
@section('page-title', __('ui.pages.stock_receiving_title'))
@section('page-subtitle', __('ui.pages.stock_receiving_subtitle'))

@section('content')
    <div class="stats-grid">
        <x-stat-card
            label="Total Receiving Batches"
            :value="number_format($stats['total_batches'])"
            hint="In current store scope"
        />
        <x-stat-card
            label="Total Units Received"
            :value="number_format($stats['total_units_received'])"
            hint="Cumulative inbound pairs"
        />
        <x-stat-card
            label="Batches This Month"
            :value="number_format($stats['batches_this_month'])"
            hint="Current calendar month"
        />
        <x-stat-card
            label="Barito / Kerobokan Units"
            :value="number_format($stats['barito_units']).' / '.number_format($stats['kerobokan_units'])"
            hint="Inbound pairs per branch"
        />
    </div>

    <x-section-card title="Receiving History" subtitle="All recorded inbound supplier batches with immutable stock movement logs">
        <x-slot:actions>
            <a href="{{ route('stock-receiving.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_receiving_full') }}</a>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-receiving.index') }}" class="filter-form-wide">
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
                <label for="date_from" class="form-label">Date From</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div>
                <label for="date_to" class="form-label">Date To</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div>
                <label for="search" class="form-label">Search Reference / Supplier</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    class="form-control"
                    placeholder="e.g. RCV-20261219 or supplier"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                @if ($filters['store_id'] || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-receiving.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($receivings->isEmpty())
            <x-empty-state
                title="No stock receiving batches recorded"
                message="Record an incoming supplier delivery to increment store inventory and start the stock movement audit trail."
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Store</th>
                            <th>Received At</th>
                            <th>Source / Supplier</th>
                            <th>Line Items</th>
                            <th>Total Pairs</th>
                            <th>Recorded By</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receivings as $receiving)
                            <tr>
                                <td><span class="sku-code">{{ $receiving->reference_number }}</span></td>
                                <td><strong>{{ $receiving->store?->name }}</strong></td>
                                <td>{{ $receiving->received_at?->format('d M Y H:i') }}</td>
                                <td>{{ $receiving->source_note ?: '—' }}</td>
                                <td>{{ number_format((int) $receiving->items_count) }}</td>
                                <td class="qty-cell qty-positive">+{{ number_format((int) ($receiving->items_sum_quantity ?? 0)) }}</td>
                                <td>{{ $receiving->receiver?->name ?? '—' }}</td>
                                <td>
                                    <x-badge :variant="$receiving->status?->badgeVariant() ?? 'neutral'">
                                        {{ $receiving->status?->label() ?? 'Unknown' }}
                                    </x-badge>
                                </td>
                                <td>
                                    <a href="{{ route('stock-receiving.show', $receiving) }}" class="btn btn-secondary btn-sm">View</a>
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
