@extends('layouts.app')

@section('title', __('ui.pages.stock_opname_title'))
@section('page-title', __('ui.pages.stock_opname_title'))
@section('page-subtitle', __('ui.pages.stock_opname_subtitle'))

@section('content')
    <div class="kpi-strip" aria-label="{{ __('ui.pages.stock_opname_title') }}">
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_sessions') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_sessions']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.draft_sessions') }}</div>
            <div class="kpi-strip-value priority-medium-value">{{ number_format($stats['draft_count']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.completed_sessions') }}</div>
            <div class="kpi-strip-value qty-positive">{{ number_format($stats['completed_count']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.discrepancy_items') }}</div>
            <div class="kpi-strip-value qty-negative">{{ number_format($stats['discrepancy_items_count']) }}</div>
        </div>
    </div>

    <x-section-card :title="__('ui.forms.opname_sessions')" :subtitle="__('ui.forms.opname_sessions_sub')">
        <x-slot:actions>
            <div class="header-actions">
                <a href="{{ route('stock-opname.count-sheet', array_filter(['store_id' => $filters['store_id'] ?? auth()->user()?->store_id])) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.print_count_sheet') }}</a>
                <a href="{{ route('stock-opname.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.new_opname') }}</a>
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('stock-opname.index') }}" class="filter-form-wide">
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
                    placeholder="e.g. OPN-20261219"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['store_id'] || $filters['status'] || $filters['date_from'] || $filters['date_to'] || $filters['search'])
                    <a href="{{ route('stock-opname.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($opnames->isEmpty())
            <x-empty-state
                :title="__('ui.forms.no_opname_title')"
                :message="__('ui.forms.no_opname_message')"
            >
                <x-slot:action>
                    <a href="{{ route('stock-opname.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.new_opname') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.reference') }}</th>
                            <th>{{ __('ui.table.store') }}</th>
                            <th>{{ __('ui.forms.opname_date') }}</th>
                            <th>{{ __('ui.table.items') }}</th>
                            <th>{{ __('ui.table.discrepancy') }}</th>
                            <th>{{ __('ui.filters.recorded_by') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                            <th>{{ __('ui.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($opnames as $opname)
                            <tr>
                                <td><span class="sku-code">{{ $opname->reference_number }}</span></td>
                                <td><strong>{{ $opname->store?->name }}</strong></td>
                                <td class="cell-nowrap">{{ $opname->opname_date?->format('d M Y') }}</td>
                                <td>{{ number_format((int) $opname->items_count) }}</td>
                                <td class="qty-cell {{ (int) $opname->discrepancy_count > 0 ? 'qty-negative' : 'diff-zero' }}">
                                    {{ number_format((int) $opname->discrepancy_count) }}
                                </td>
                                <td>{{ $opname->conductor?->name ?? '-' }}</td>
                                <td>
                                    <x-badge :variant="$opname->status?->badgeVariant() ?? 'neutral'">
                                        {{ $opname->status?->label() ?? '-' }}
                                    </x-badge>
                                </td>
                                <td>
                                    <a href="{{ route('stock-opname.show', $opname) }}" class="btn {{ $opname->isDraft() ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                                        {{ $opname->isDraft() ? __('ui.forms.review_finalize') : __('ui.actions.view') }}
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
