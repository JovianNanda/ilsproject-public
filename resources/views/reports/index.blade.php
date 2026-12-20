@extends('layouts.app')

@section('title', __('ui.pages.reports_title'))
@section('page-title', __('ui.pages.reports_title'))
@section('page-subtitle', __('ui.pages.reports_subtitle'))

@section('content')
    @php
        $activeType = $filters['report_type'];
        $pdfQuery = array_filter([
            'report_type' => $activeType,
            'store_id' => $filters['store_id'],
            'category_id' => $filters['category_id'],
            'stock_state' => $activeType === 'stock_summary' && $filters['stock_state'] !== 'all' ? $filters['stock_state'] : null,
            'movement_type' => $activeType === 'stock_movements' ? $filters['movement_type'] : null,
            'priority' => $activeType === 'restock_priority' && $filters['priority'] !== 'all' ? $filters['priority'] : null,
            'date_from' => $activeType === 'stock_movements' ? $filters['date_from'] : null,
            'date_to' => $activeType === 'stock_movements' ? $filters['date_to'] : null,
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <x-section-card :title="__('ui.reports.config_title')" :subtitle="__('ui.reports.config_subtitle')">
        <x-slot:actions>
            <div class="header-actions">
                <a href="{{ route('reports.csv', $pdfQuery) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.download_csv') }}</a>
                <a href="{{ route('reports.pdf', $pdfQuery) }}" class="btn btn-primary btn-sm">{{ __('ui.actions.download_pdf') }}</a>
            </div>
        </x-slot:actions>

        <div class="report-tabs" role="tablist" aria-label="{{ __('ui.reports.config_title') }}">
            <a
                href="{{ route('reports.index', ['report_type' => 'stock_summary']) }}"
                class="report-tab {{ $activeType === 'stock_summary' ? 'is-active' : '' }}"
            >
                {{ __('ui.reports.tab_summary') }}
            </a>
            <a
                href="{{ route('reports.index', ['report_type' => 'stock_movements']) }}"
                class="report-tab {{ $activeType === 'stock_movements' ? 'is-active' : '' }}"
            >
                {{ __('ui.reports.tab_movements') }}
            </a>
            <a
                href="{{ route('reports.index', ['report_type' => 'restock_priority']) }}"
                class="report-tab {{ $activeType === 'restock_priority' ? 'is-active' : '' }}"
            >
                {{ __('ui.reports.tab_restock') }}
            </a>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="filter-form-wide">
            <input type="hidden" name="report_type" value="{{ $activeType }}">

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

            @if ($activeType === 'stock_summary')
                <div>
                    <label for="stock_state" class="form-label">{{ __('ui.filters.stock_state') }}</label>
                    <select id="stock_state" name="stock_state" class="form-control">
                        <option value="all" {{ $filters['stock_state'] === 'all' ? 'selected' : '' }}>{{ __('ui.filters.all_states') }}</option>
                        <option value="zero" {{ $filters['stock_state'] === 'zero' ? 'selected' : '' }}>{{ __('ui.filters.state_zero') }}</option>
                        <option value="low" {{ $filters['stock_state'] === 'low' ? 'selected' : '' }}>{{ __('ui.filters.state_low') }}</option>
                        <option value="available" {{ $filters['stock_state'] === 'available' ? 'selected' : '' }}>{{ __('ui.filters.state_available') }}</option>
                    </select>
                </div>
            @elseif ($activeType === 'restock_priority')
                <div>
                    <label for="priority" class="form-label">{{ __('ui.filters.priority_level') }}</label>
                    <select id="priority" name="priority" class="form-control">
                        <option value="all" {{ $filters['priority'] === 'all' ? 'selected' : '' }}>{{ __('ui.priority.all_option') }}</option>
                        <option value="high" {{ $filters['priority'] === 'high' ? 'selected' : '' }}>{{ __('ui.priority.high_option') }}</option>
                        <option value="medium" {{ $filters['priority'] === 'medium' ? 'selected' : '' }}>{{ __('ui.priority.medium_option') }}</option>
                        <option value="low" {{ $filters['priority'] === 'low' ? 'selected' : '' }}>{{ __('ui.priority.low_option') }}</option>
                    </select>
                </div>
            @elseif ($activeType === 'stock_movements')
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
                    <label for="date_from" class="form-label">{{ __('ui.filters.date_from') }}</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
                </div>

                <div>
                    <label for="date_to" class="form-label">{{ __('ui.filters.date_to') }}</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
                </div>
            @endif

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.generate_preview') }}</button>
                <a href="{{ route('reports.index', ['report_type' => $activeType]) }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
            </div>
        </form>
    </x-section-card>

    @if ($activeType === 'stock_summary')
        <div class="kpi-strip">
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.tracked_rows') }}</div>
                <div class="kpi-strip-value">{{ number_format($report['stats']['tracked_rows']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.total_stock_units') }}</div>
                <div class="kpi-strip-value">{{ number_format($report['stats']['total_units']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.status.out_of_stock') }}</div>
                <div class="kpi-strip-value qty-negative">{{ number_format($report['stats']['out_of_stock']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.status.low_stock') }}</div>
                <div class="kpi-strip-value priority-medium-value">{{ number_format($report['stats']['low_stock']) }}</div>
            </div>
        </div>
    @elseif ($activeType === 'stock_movements')
        <div class="kpi-strip">
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.total_movements') }}</div>
                <div class="kpi-strip-value">{{ number_format($report['stats']['total_movements']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.total_inflow') }}</div>
                <div class="kpi-strip-value qty-positive">+{{ number_format($report['stats']['total_inflow']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.total_outflow') }}</div>
                <div class="kpi-strip-value qty-negative">-{{ number_format($report['stats']['total_outflow']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.net_change') }}</div>
                <div class="kpi-strip-value">{{ ($report['stats']['net_change'] >= 0 ? '+' : '').number_format($report['stats']['net_change']) }}</div>
            </div>
        </div>
    @else
        <div class="kpi-strip">
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.priority.high') }}</div>
                <div class="kpi-strip-value qty-negative">{{ number_format($report['stats']['high_count']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.priority.medium') }}</div>
                <div class="kpi-strip-value priority-medium-value">{{ number_format($report['stats']['medium_count']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.priority.low') }}</div>
                <div class="kpi-strip-value qty-positive">{{ number_format($report['stats']['low_count']) }}</div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label">{{ __('ui.kpi.total_deficit') }}</div>
                <div class="kpi-strip-value">{{ number_format($report['stats']['total_deficit_units']) }}</div>
            </div>
        </div>
    @endif

    <x-section-card :title="$report['title']" :subtitle="$report['subtitle']">
        @if ($report['rows']->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_report_title')"
                :message="__('ui.empty.no_report_message')"
            />
        @else
            <div class="table-responsive">
                @if ($activeType === 'stock_summary')
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.table.sku') }}</th>
                                <th>{{ __('ui.table.model') }}</th>
                                <th>{{ __('ui.table.category') }}</th>
                                <th>{{ __('ui.table.color') }}</th>
                                <th>{{ __('ui.table.size') }}</th>
                                <th>{{ __('ui.table.store') }}</th>
                                <th>{{ __('ui.table.qty') }}</th>
                                <th>{{ __('ui.table.minimum_stock') }}</th>
                                <th>{{ __('ui.table.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['rows'] as $inventory)
                                @php
                                    $variant = $inventory->productVariant;
                                    $product = $variant?->product;
                                    $color = $variant?->color;
                                    $isOut = $inventory->quantity === 0;
                                    $isLow = $inventory->minimum_stock > 0 && $inventory->quantity <= $inventory->minimum_stock;
                                @endphp
                                <tr>
                                    <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                    <td><strong>{{ $product?->name }}</strong></td>
                                    <td>{{ $product?->category?->name }}</td>
                                    <td><x-color-dot :hex="$color?->hex_code" :name="$color?->name ?? '-'" /></td>
                                    <td>{{ $variant?->size?->name }}</td>
                                    <td>{{ $inventory->store?->name }}</td>
                                    <td class="qty-cell {{ $isOut ? 'qty-zero' : '' }}">{{ number_format($inventory->quantity) }}</td>
                                    <td>{{ number_format($inventory->minimum_stock) }}</td>
                                    <td>
                                        @if ($isOut)
                                            <x-badge variant="danger">{{ __('ui.status.out_of_stock') }}</x-badge>
                                        @elseif ($isLow)
                                            <x-badge variant="warning">{{ __('ui.status.low_stock') }}</x-badge>
                                        @else
                                            <x-badge variant="success">{{ __('ui.status.available') }}</x-badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @elseif ($activeType === 'stock_movements')
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.table.occurred_at') }}</th>
                                <th>{{ __('ui.table.type') }}</th>
                                <th>{{ __('ui.table.store') }}</th>
                                <th>{{ __('ui.table.sku') }}</th>
                                <th>{{ __('ui.table.before') }}</th>
                                <th>{{ __('ui.table.change') }}</th>
                                <th>{{ __('ui.table.after') }}</th>
                                <th>{{ __('ui.table.reference') }}</th>
                                <th>{{ __('ui.table.user') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['rows'] as $movement)
                                <tr>
                                    <td class="cell-nowrap">{{ $movement->occurred_at?->format('d M Y H:i') }}</td>
                                    <td><x-badge :variant="$movement->movementTypeBadge()">{{ $movement->movementTypeLabel() }}</x-badge></td>
                                    <td>{{ $movement->store?->name }}</td>
                                    <td><span class="sku-code">{{ $movement->productVariant?->sku }}</span></td>
                                    <td class="qty-cell">{{ number_format($movement->quantity_before) }}</td>
                                    <td class="qty-cell {{ $movement->quantity_change >= 0 ? 'qty-positive' : 'qty-negative' }}">
                                        {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}
                                    </td>
                                    <td class="qty-cell">{{ number_format($movement->quantity_after) }}</td>
                                    <td>{{ $movement->referenceNumber() ?: '-' }}</td>
                                    <td>{{ $movement->user?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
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
                            @foreach ($report['rows'] as $inventory)
                                @php
                                    $variant = $inventory->productVariant;
                                    $meta = \App\Services\RestockPriorityService::classifyPriority($inventory);
                                @endphp
                                <tr>
                                    <td><x-badge :variant="$meta['badge']">{{ $meta['label'] }}</x-badge></td>
                                    <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                    <td><strong>{{ $variant?->product?->name }}</strong></td>
                                    <td>{{ $variant?->product?->category?->name }}</td>
                                    <td>{{ $variant?->color?->name }}</td>
                                    <td>{{ $variant?->size?->name }}</td>
                                    <td>{{ $inventory->store?->name }}</td>
                                    <td class="qty-cell">{{ number_format($inventory->quantity) }}</td>
                                    <td class="qty-cell">{{ number_format($inventory->minimum_stock) }}</td>
                                    <td class="qty-cell qty-negative">{{ number_format($meta['deficit']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{ $report['rows']->links() }}
        @endif
    </x-section-card>
@endsection
