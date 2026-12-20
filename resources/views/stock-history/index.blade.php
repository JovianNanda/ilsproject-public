@extends('layouts.app')

@section('title', __('ui.pages.stock_history_title'))
@section('page-title', __('ui.pages.stock_history_title'))
@section('page-subtitle', __('ui.pages.stock_history_subtitle'))

@section('content')
    <div class="stats-grid">
        <x-stat-card
            label="Total Movements"
            :value="number_format($stats['total_movements'])"
            hint="Entries matching active filters"
        />
        <x-stat-card
            label="Total Inflow (+)"
            :value="'+'.number_format($stats['total_inflow'])"
            hint="Receiving, returns, positive adjustments"
        />
        <x-stat-card
            label="Total Outflow (-)"
            :value="'-'.number_format($stats['total_outflow'])"
            hint="Dispatches, shortages, reductions"
        />
        <x-stat-card
            label="Net Change"
            :value="($stats['net_change'] >= 0 ? '+' : '').number_format($stats['net_change'])"
            hint="Inflow minus outflow in scope"
        />
    </div>

    <x-section-card title="Movement Audit Ledger" subtitle="Inspect receiving batches, inter-store transfers, stock opname reconciliations, and manual adjustments">
        <x-slot:actions>
            @php
                $historyExportParams = array_filter(['report_type' => 'stock_movements', 'store_id' => $filters['store_id'], 'movement_type' => $filters['movement_type'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']]);
            @endphp
            <div class="header-actions">
                <a href="{{ route('reports.csv', $historyExportParams) }}" class="btn btn-secondary btn-sm">
                    {{ __('ui.actions.export_csv') }}
                </a>
                <a href="{{ route('reports.pdf', $historyExportParams) }}" class="btn btn-secondary btn-sm">
                    {{ __('ui.actions.export_pdf') }}
                </a>
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-history.index') }}" class="filter-form-wide">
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
                <label for="movement_type" class="form-label">{{ __('ui.filters.movement_type') }}</label>
                <select id="movement_type" name="movement_type" class="form-control">
                    <option value="">{{ __('ui.filters.all_types') }}</option>
                    @foreach ($movementTypes as $type)
                        <option value="{{ $type->value }}" {{ $filters['movement_type'] === $type->value ? 'selected' : '' }}>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="user_id" class="form-label">{{ __('ui.filters.recorded_by') }}</label>
                <select id="user_id" name="user_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_users') }}</option>
                    @foreach ($users as $account)
                        <option value="{{ $account->id }}" {{ $filters['user_id'] === $account->id ? 'selected' : '' }}>
                            {{ $account->name }}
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
                    placeholder="{{ __('ui.filters.search_history_placeholder') }}"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['store_id'] || $filters['movement_type'] || $filters['user_id'] || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-history.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($movements->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_movements_title')"
                :message="__('ui.empty.no_movements_message')"
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.occurred_at') }}</th>
                            <th>{{ __('ui.table.type') }}</th>
                            <th>{{ __('ui.table.store') }}</th>
                            <th>{{ __('ui.table.sku') }}</th>
                            <th>{{ __('ui.table.variant') }}</th>
                            <th>{{ __('ui.table.before') }}</th>
                            <th>{{ __('ui.table.change') }}</th>
                            <th>{{ __('ui.table.after') }}</th>
                            <th>{{ __('ui.table.reference') }}</th>
                            <th>{{ __('ui.table.user') }}</th>
                            <th>{{ __('ui.table.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movements as $movement)
                            @php
                                $variant = $movement->productVariant;
                                $refNumber = $movement->referenceNumber();
                                $refRoute = $movement->referenceRoute();
                            @endphp
                            <tr>
                                <td style="white-space: nowrap;">{{ $movement->occurred_at?->format('d M Y H:i') }}</td>
                                <td>
                                    <x-badge :variant="$movement->movementTypeBadge()">
                                        {{ $movement->movementTypeLabel() }}
                                    </x-badge>
                                </td>
                                <td>{{ $movement->store?->name }}</td>
                                <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                <td>{{ $variant?->product?->name }} / {{ $variant?->color?->name }} / {{ $variant?->size?->name }}</td>
                                <td class="qty-cell">{{ number_format($movement->quantity_before) }}</td>
                                <td class="qty-cell {{ $movement->quantity_change >= 0 ? 'qty-positive' : 'qty-negative' }}">
                                    {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}
                                </td>
                                <td class="qty-cell">{{ number_format($movement->quantity_after) }}</td>
                                <td style="white-space: nowrap;">
                                    @if ($refNumber && $refRoute)
                                        @can('manage-stock-operations')
                                            <a href="{{ $refRoute }}" class="sku-code" style="text-decoration: underline;">
                                                {{ $refNumber }}
                                            </a>
                                        @else
                                            <span class="sku-code">{{ $refNumber }}</span>
                                        @endcan
                                    @elseif ($refNumber)
                                        <span class="sku-code">{{ $refNumber }}</span>
                                    @else
                                        <span class="qty-zero">—</span>
                                    @endif
                                </td>
                                <td>{{ $movement->user?->name ?? '—' }}</td>
                                <td>{{ $movement->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $movements->links() }}
        @endif
    </x-section-card>
@endsection
