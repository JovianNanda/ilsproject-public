@extends('layouts.app')

@section('title', __('ui.pages.restock_priority_title'))
@section('page-title', __('ui.pages.restock_priority_title'))
@section('page-subtitle', __('ui.pages.restock_priority_subtitle'))

@section('content')
    <div class="stats-grid">
        <div class="stat-card is-priority-high">
            <div class="stat-label">{{ __('ui.priority.high') }}</div>
            <div class="stat-value qty-negative">{{ number_format($stats['high_count']) }}</div>
            <div class="stat-hint">{{ __('ui.dashboard.triage_high_hint') }}</div>
        </div>
        <div class="stat-card is-priority-medium">
            <div class="stat-label">{{ __('ui.priority.medium') }}</div>
            <div class="stat-value priority-medium-value">{{ number_format($stats['medium_count']) }}</div>
            <div class="stat-hint">{{ __('ui.dashboard.triage_medium_hint') }}</div>
        </div>
        <div class="stat-card is-priority-low">
            <div class="stat-label">{{ __('ui.priority.low') }}</div>
            <div class="stat-value qty-positive">{{ number_format($stats['low_count']) }}</div>
            <div class="stat-hint">{{ __('ui.dashboard.triage_low_hint') }}</div>
        </div>
        <x-stat-card
            :label="__('ui.table.deficit')"
            :value="number_format($stats['total_deficit_units'])"
            :hint="__('ui.priority.healthy_variants_hint', ['count' => number_format($stats['healthy_count'])])"
        />
    </div>

    <x-section-card :title="__('ui.pages.restock_priority_title')" :subtitle="__('ui.reports.restock_subtitle')">
        <x-slot:actions>
            <div class="header-actions">
                @can('manage-stock-operations')
                    <a href="{{ route('stock-overview.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.set_minimums') }}</a>
                    <a href="{{ route('stock-receiving.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_receiving') }}</a>
                @endcan
                @php
                    $restockExportParams = array_filter([
                        'report_type' => 'restock_priority',
                        'store_id' => $filters['store_id'],
                        'category_id' => $filters['category_id'],
                        'priority' => $filters['priority'] !== 'all' ? $filters['priority'] : null,
                    ]);
                @endphp
                <a href="{{ route('reports.csv', $restockExportParams) }}" class="btn btn-secondary btn-sm">
                    {{ __('ui.actions.export_csv') }}
                </a>
                <a href="{{ route('reports.pdf', $restockExportParams) }}" class="btn btn-secondary btn-sm">
                    {{ __('ui.actions.export_pdf') }}
                </a>
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('restock-priority.index') }}" class="filter-form-wide">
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
                <label for="category_id" class="form-label">{{ __('ui.filters.category') }}</label>
                <select id="category_id" name="category_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ $filters['category_id'] === $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="priority" class="form-label">{{ __('ui.filters.priority_level') }}</label>
                <select id="priority" name="priority" class="form-control">
                    <option value="all" {{ $filters['priority'] === 'all' ? 'selected' : '' }}>{{ __('ui.priority.all_option') }}</option>
                    <option value="high" {{ $filters['priority'] === 'high' ? 'selected' : '' }}>{{ __('ui.priority.high_option') }}</option>
                    <option value="medium" {{ $filters['priority'] === 'medium' ? 'selected' : '' }}>{{ __('ui.priority.medium_option') }}</option>
                    <option value="low" {{ $filters['priority'] === 'low' ? 'selected' : '' }}>{{ __('ui.priority.low_option') }}</option>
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
                    placeholder="{{ __('ui.filters.search_sku_placeholder') }}"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['store_id'] || $filters['category_id'] || $filters['priority'] !== 'all' || $filters['search'])
                    <a href="{{ route('restock-priority.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($items->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_restock_title')"
                :message="__('ui.empty.no_restock_message')"
            >
                @if ($filters['store_id'] || $filters['category_id'] || $filters['priority'] !== 'all' || $filters['search'])
                    <x-slot:action>
                        <a href="{{ route('restock-priority.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.reset') }}</a>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.priority') }}</th>
                            <th>{{ __('ui.table.sku') }}</th>
                            <th>{{ __('ui.table.model') }}</th>
                            <th>{{ __('ui.table.category') }}</th>
                            <th>{{ __('ui.table.color') }}</th>
                            <th>{{ __('ui.table.size') }}</th>
                            <th>{{ __('ui.table.store') }}</th>
                            <th>{{ __('ui.table.current_qty') }}</th>
                            <th>{{ __('ui.table.minimum_stock') }}</th>
                            <th>{{ __('ui.table.deficit') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $inventory)
                            @php
                                $variant = $inventory->productVariant;
                                $product = $variant?->product;
                                $color = $variant?->color;
                                $meta = \App\Services\RestockPriorityService::classifyPriority($inventory);
                            @endphp
                            <tr>
                                <td>
                                    <x-badge :variant="$meta['badge']">{{ $meta['label'] }}</x-badge>
                                </td>
                                <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                <td><strong>{{ $product?->name }}</strong></td>
                                <td>{{ $product?->category?->name }}</td>
                                <td><x-color-dot :hex="$color?->hex_code" :name="$color?->name ?? '-'" /></td>
                                <td>{{ $variant?->size?->name }}</td>
                                <td>{{ $inventory->store?->name }}</td>
                                <td class="qty-cell {{ $inventory->quantity === 0 ? 'qty-negative' : '' }}">
                                    {{ number_format($inventory->quantity) }}
                                </td>
                                <td class="qty-cell">{{ number_format($inventory->minimum_stock) }}</td>
                                <td class="qty-cell {{ $meta['deficit'] > 0 ? 'qty-negative' : 'diff-zero' }}">
                                    {{ $meta['deficit'] > 0 ? __('ui.status.pairs_unit', ['count' => number_format($meta['deficit'])]) : '0' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        @endif
    </x-section-card>
@endsection
