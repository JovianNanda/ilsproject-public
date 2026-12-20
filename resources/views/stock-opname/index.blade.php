@extends('layouts.app')

@section('title', __('ui.pages.stock_opname_title'))
@section('page-title', __('ui.pages.stock_opname_title'))
@section('page-subtitle', __('ui.pages.stock_opname_subtitle'))

@section('content')
    <div class="stats-grid">
        <x-stat-card
            label="Total Sessions"
            :value="number_format($stats['total_sessions'])"
            hint="In current store scope"
        />
        <x-stat-card
            label="Draft Sessions"
            :value="number_format($stats['draft_count'])"
            hint="Awaiting review & finalization"
        />
        <x-stat-card
            label="Completed Sessions"
            :value="number_format($stats['completed_count'])"
            hint="Reconciled into inventory"
        />
        <x-stat-card
            label="Discrepancy Items"
            :value="number_format($stats['discrepancy_items_count'])"
            hint="Rows with non-zero variance"
        />
    </div>

    <x-section-card title="Opname Sessions" subtitle="Review physical count drafts before finalizing stock adjustments into the ledger">
        <x-slot:actions>
            <div class="header-actions">
                <a href="{{ route('stock-opname.count-sheet', array_filter(['store_id' => $filters['store_id'] ?? auth()->user()?->store_id])) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.print_count_sheet') }}</a>
                <a href="{{ route('stock-opname.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.new_opname') }}</a>
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-opname.index') }}" class="filter-form-wide">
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
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" {{ $filters['status'] === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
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
                <label for="search" class="form-label">Search Reference / Notes</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    class="form-control"
                    placeholder="e.g. OPN-20261219"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                @if ($filters['store_id'] || $filters['status'] || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($opnames->isEmpty())
            <x-empty-state
                title="No stock opname sessions recorded"
                message="Start a new physical count session to compare shelf quantities with system records."
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Store</th>
                            <th>Opname Date</th>
                            <th>Items Counted</th>
                            <th>Discrepancies</th>
                            <th>Conducted By</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($opnames as $opname)
                            <tr>
                                <td><span class="sku-code">{{ $opname->reference_number }}</span></td>
                                <td><strong>{{ $opname->store?->name }}</strong></td>
                                <td>{{ $opname->opname_date?->format('d M Y') }}</td>
                                <td>{{ number_format((int) $opname->items_count) }}</td>
                                <td class="qty-cell {{ (int) $opname->discrepancy_count > 0 ? 'qty-negative' : 'diff-zero' }}">
                                    {{ number_format((int) $opname->discrepancy_count) }}
                                </td>
                                <td>{{ $opname->conductor?->name ?? '—' }}</td>
                                <td>
                                    <x-badge :variant="$opname->status?->badgeVariant() ?? 'neutral'">
                                        {{ $opname->status?->label() ?? 'Unknown' }}
                                    </x-badge>
                                </td>
                                <td>
                                    <a href="{{ route('stock-opname.show', $opname) }}" class="btn {{ $opname->isDraft() ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                                        {{ $opname->isDraft() ? 'Review / Finalize' : 'View' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $opnames->links() }}
        @endif
    </x-section-card>
@endsection
