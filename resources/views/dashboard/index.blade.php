@extends('layouts.app')

@section('title', __('ui.dashboard.title'))
@section('page-title', __('ui.dashboard.page_title'))
@section('page-subtitle', __('ui.dashboard.page_subtitle'))

@section('content')
    @php
        $totalStockAllStores = $metrics['barito_stock'] + $metrics['kerobokan_stock'];
        $baritoUrl = $stores->firstWhere('code', 'BRT')?->id;
        $restockPdfParams = array_filter([
            'report_type' => 'restock_priority',
            'store_id' => $filters['store_id'],
        ]);
        $maxVariants = max(1, (int) $categories->max('variants_count'));
    @endphp

    {{-- Band 1: Operational Command Banner + 3-Tier Restock Priority Triage --}}
    <section class="command-banner" aria-label="{{ __('ui.dashboard.command_heading') }}">
        <div>
            <h2 class="command-heading">{{ __('ui.dashboard.command_heading') }}</h2>
            <p class="command-summary">
                {{ __('ui.dashboard.command_summary', [
                    'stores' => $stores->count(),
                    'models' => number_format($metrics['total_models']),
                    'variants' => number_format($metrics['total_variants']),
                    'units' => number_format($totalStockAllStores),
                ]) }}
            </p>
            <div class="command-actions">
                @can('manage-stock-operations')
                    <a href="{{ route('stock-receiving.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.record_receiving') }}</a>
                    <a href="{{ route('stock-distribution.create') }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.create_distribution') }}</a>
                    <a href="{{ route('stock-opname.create') }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.new_opname') }}</a>
                @else
                    <a href="{{ route('reports.pdf', $restockPdfParams) }}" class="btn btn-primary btn-sm">{{ __('ui.dashboard.quick_download_restock') }}</a>
                    <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.dashboard.quick_open_reports') }}</a>
                    @can('manage-users')
                        <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.dashboard.quick_manage_users') }}</a>
                    @endcan
                @endcan
            </div>
        </div>

        <div>
            <div class="triage-strip-label">{{ __('ui.dashboard.triage_heading') }}</div>
            <div class="triage-grid">
                <a
                    href="{{ route('restock-priority.index', array_filter(['priority' => 'high', 'store_id' => $filters['store_id']])) }}"
                    class="triage-tile is-high"
                >
                    <span class="triage-top">
                        <span class="triage-dot" aria-hidden="true"></span>
                        <span>{{ __('ui.dashboard.triage_high') }}</span>
                    </span>
                    <span class="triage-count">{{ number_format($restockSummary['high_count']) }}</span>
                    <span class="triage-hint">{{ __('ui.dashboard.triage_high_hint') }}</span>
                </a>

                <a
                    href="{{ route('restock-priority.index', array_filter(['priority' => 'medium', 'store_id' => $filters['store_id']])) }}"
                    class="triage-tile is-medium"
                >
                    <span class="triage-top">
                        <span class="triage-dot" aria-hidden="true"></span>
                        <span>{{ __('ui.dashboard.triage_medium') }}</span>
                    </span>
                    <span class="triage-count">{{ number_format($restockSummary['medium_count']) }}</span>
                    <span class="triage-hint">{{ __('ui.dashboard.triage_medium_hint') }}</span>
                </a>

                <a
                    href="{{ route('restock-priority.index', array_filter(['priority' => 'low', 'store_id' => $filters['store_id']])) }}"
                    class="triage-tile is-low"
                >
                    <span class="triage-top">
                        <span class="triage-dot" aria-hidden="true"></span>
                        <span>{{ __('ui.dashboard.triage_low') }}</span>
                    </span>
                    <span class="triage-count">{{ number_format($restockSummary['low_count']) }}</span>
                    <span class="triage-hint">{{ __('ui.dashboard.triage_low_hint') }}</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Band 2: Core KPI Strip --}}
    <div class="stats-grid">
        <x-stat-card
            :label="__('ui.dashboard.total_models')"
            :value="number_format($metrics['total_models'])"
            :hint="__('ui.dashboard.total_models_hint', ['count' => $categories->count()])"
        />
        <x-stat-card
            :label="__('ui.dashboard.total_variants')"
            :value="number_format($metrics['total_variants'])"
            :hint="__('ui.dashboard.total_variants_hint')"
        />
        <x-stat-card
            :label="__('ui.dashboard.barito_stock')"
            :value="number_format($metrics['barito_stock'])"
            :hint="__('ui.dashboard.barito_stock_hint')"
        />
        <x-stat-card
            :label="__('ui.dashboard.kerobokan_stock')"
            :value="number_format($metrics['kerobokan_stock'])"
            :hint="__('ui.dashboard.kerobokan_stock_hint')"
        />
    </div>

    {{-- Band 3: Asymmetric Branch Comparison & Category Coverage --}}
    <div class="asymmetric-grid">
        <x-section-card :title="__('ui.dashboard.store_breakdown')" :subtitle="__('ui.dashboard.store_breakdown_sub')">
            <div class="branch-list">
                @foreach ($stores as $index => $store)
                    @php
                        $storeQty = (int) ($store->inventories_sum_quantity ?? 0);
                        $sharePct = $totalStockAllStores > 0 ? round(($storeQty / $totalStockAllStores) * 100) : 0;
                        $coveragePct = $store->inventories_count > 0 ? round(($store->in_stock_count / $store->inventories_count) * 100) : 0;
                    @endphp
                    <div class="branch-card">
                        <div class="branch-card-top">
                            <div style="min-width: 0;">
                                <div class="branch-title">
                                    {{ $store->name }}<span class="branch-code">{{ $store->code }}</span>
                                </div>
                                <div class="branch-address">{{ $store->address ?? 'Bali' }}</div>
                            </div>
                            <div class="branch-qty">
                                <div class="branch-qty-value">{{ number_format($storeQty) }}</div>
                                <div class="branch-qty-label">{{ __('ui.dashboard.total_pairs') }}</div>
                            </div>
                        </div>

                        <div class="meter-track" aria-hidden="true">
                            <div class="meter-fill {{ $index > 0 ? 'is-secondary' : '' }}" style="width: {{ $totalStockAllStores > 0 ? $sharePct : $coveragePct }}%;"></div>
                        </div>

                        <div class="branch-card-foot">
                            <div class="branch-stats">
                                <span>{{ __('ui.dashboard.in_stock_variants', ['count' => number_format((int) $store->in_stock_count)]) }}</span>
                                <span>{{ __('ui.dashboard.out_of_stock_variants', ['count' => number_format((int) $store->out_of_stock_count)]) }}</span>
                                @if ($totalStockAllStores > 0)
                                    <span>{{ __('ui.dashboard.share_of_total', ['pct' => $sharePct]) }}</span>
                                @endif
                            </div>
                            <a href="{{ route('stock-overview.index', ['store_id' => $store->id]) }}" class="branch-link">
                                {{ __('ui.dashboard.view_branch') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-section-card>

        <x-section-card :title="__('ui.dashboard.catalog_by_category')" :subtitle="__('ui.dashboard.catalog_by_category_sub')">
            <div class="breakdown-list">
                @foreach ($categories as $category)
                    @php
                        $catVariants = (int) $category->variants_count;
                        $catStock = (int) ($category->total_stock ?? 0);
                        $barWidth = (int) round(($catVariants / $maxVariants) * 100);
                    @endphp
                    <div class="breakdown-item">
                        <div class="breakdown-row">
                            <div style="min-width: 0;">
                                <div class="breakdown-title">{{ $category->name }}</div>
                                <div class="breakdown-meta">
                                    {{ __('ui.dashboard.models_count', ['count' => number_format((int) $category->products_count)]) }}
                                    ·
                                    {{ __('ui.dashboard.pairs_label', ['count' => number_format($catStock)]) }}
                                </div>
                            </div>
                            <div class="breakdown-metric">
                                <div class="breakdown-metric-value">{{ number_format($catVariants) }}</div>
                                <div class="breakdown-metric-label">{{ __('ui.dashboard.variants_label') }}</div>
                            </div>
                        </div>
                        <div class="meter-track" style="margin-bottom: 0;" aria-hidden="true">
                            <div class="meter-fill" style="width: {{ $barWidth }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-section-card>
    </div>

    {{-- Band 4: Asymmetric Restock Priority Queue (with direct PDF) & Recent Stock Movements --}}
    <div class="asymmetric-grid">
        <x-section-card :title="__('ui.dashboard.restock_summary')" :subtitle="__('ui.dashboard.restock_summary_sub')">
            <x-slot:actions>
                <div class="header-actions">
                    @if ($restockSummary['urgent_total'] > 0)
                        <x-badge variant="danger">{{ __('ui.dashboard.urgent_badge', ['count' => number_format($restockSummary['urgent_total'])]) }}</x-badge>
                    @else
                        <x-badge variant="success">{{ __('ui.dashboard.all_healthy') }}</x-badge>
                    @endif
                    <a href="{{ route('reports.pdf', $restockPdfParams) }}" class="btn btn-primary btn-sm">
                        {{ __('ui.actions.download_pdf') }}
                    </a>
                    <a href="{{ route('restock-priority.index', array_filter(['store_id' => $filters['store_id']])) }}" class="btn btn-secondary btn-sm">
                        {{ __('ui.dashboard.view_all') }}
                    </a>
                </div>
            </x-slot:actions>

            @if ($restockSummary['items']->isEmpty())
                <x-empty-state
                    :title="__('ui.dashboard.restock_empty_title')"
                    :message="__('ui.dashboard.restock_empty_message')"
                />
            @else
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.table.store') }}</th>
                                <th>{{ __('ui.table.sku') }}</th>
                                <th>{{ __('ui.table.variant') }}</th>
                                <th>{{ __('ui.table.qty') }}</th>
                                <th>{{ __('ui.table.priority') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($restockSummary['items'] as $item)
                                @php
                                    $variant = $item->productVariant;
                                    $meta = \App\Services\RestockPriorityService::classifyPriority($item);
                                @endphp
                                <tr>
                                    <td>{{ $item->store?->code ?? $item->store?->name }}</td>
                                    <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                    <td>{{ $variant?->product?->name }} / {{ $variant?->color?->name }} / {{ $variant?->size?->name }}</td>
                                    <td class="qty-cell {{ $item->quantity === 0 ? 'qty-negative' : '' }}">
                                        {{ number_format($item->quantity) }}
                                    </td>
                                    <td><x-badge :variant="$meta['badge']">{{ $meta['label'] }}</x-badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-section-card>

        <x-section-card :title="__('ui.dashboard.recent_movements')" :subtitle="__('ui.dashboard.recent_movements_sub', ['count' => number_format($metrics['total_movements'])])">
            <x-slot:actions>
                @if ($recentMovements->isNotEmpty())
                    <div class="header-actions">
                        <x-badge variant="success">{{ __('ui.dashboard.live_audit') }}</x-badge>
                        <a href="{{ route('stock-history.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.dashboard.view_history') }}</a>
                    </div>
                @endif
            </x-slot:actions>

            @if ($recentMovements->isEmpty())
                <x-empty-state
                    :title="__('ui.dashboard.movements_empty_title')"
                    :message="__('ui.dashboard.movements_empty_message')"
                />
            @else
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.table.time') }}</th>
                                <th>{{ __('ui.table.store') }}</th>
                                <th>{{ __('ui.table.sku') }}</th>
                                <th>{{ __('ui.table.type') }}</th>
                                <th>{{ __('ui.table.change') }}</th>
                                <th>{{ __('ui.table.after') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentMovements as $movement)
                                <tr>
                                    <td style="white-space: nowrap;">{{ $movement->occurred_at?->format('d M H:i') }}</td>
                                    <td>{{ $movement->store?->code ?? $movement->store?->name }}</td>
                                    <td><span class="sku-code">{{ $movement->productVariant?->sku }}</span></td>
                                    <td>
                                        <x-badge :variant="$movement->movementTypeBadge()">
                                            {{ $movement->movementTypeLabel() }}
                                        </x-badge>
                                    </td>
                                    <td class="qty-cell {{ $movement->quantity_change >= 0 ? 'qty-positive' : 'qty-negative' }}">
                                        {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}
                                    </td>
                                    <td class="qty-cell">{{ number_format($movement->quantity_after) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-section-card>
    </div>

    {{-- Band 5: Quick Cross-Store Stock Lookup --}}
    <x-section-card
        :title="__('ui.dashboard.initial_inventory')"
        :subtitle="__('ui.dashboard.initial_inventory_sub', ['count' => number_format($metrics['total_inventory_records'])])"
    >
        <div class="store-pills" role="navigation" aria-label="{{ __('ui.filters.store') }}">
            <a
                href="{{ route('dashboard', array_filter(['category_id' => $filters['category_id'], 'search' => $filters['search']])) }}"
                class="store-pill {{ $filters['store_id'] === null ? 'is-active' : '' }}"
            >
                {{ __('ui.filters.all_stores') }}
            </a>
            @foreach ($stores as $store)
                <a
                    href="{{ route('dashboard', array_filter(['store_id' => $store->id, 'category_id' => $filters['category_id'], 'search' => $filters['search']])) }}"
                    class="store-pill {{ $filters['store_id'] === $store->id ? 'is-active' : '' }}"
                >
                    {{ $store->name }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="filter-form">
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
                @if ($filters['store_id'] || $filters['category_id'] || $filters['search'])
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($inventories->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_inventory_title')"
                :message="__('ui.empty.no_inventory_message')"
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.sku') }}</th>
                            <th>{{ __('ui.table.model') }}</th>
                            <th>{{ __('ui.table.category') }}</th>
                            <th>{{ __('ui.table.color') }}</th>
                            <th>{{ __('ui.table.size') }}</th>
                            <th>{{ __('ui.table.store') }}</th>
                            <th>{{ __('ui.table.quantity') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($inventories as $inventory)
                            @php
                                $variant = $inventory->productVariant;
                                $product = $variant?->product;
                                $color = $variant?->color;
                                $meta = \App\Services\RestockPriorityService::classifyPriority($inventory);
                                $isUrgent = $inventory->quantity <= 2 || ($inventory->minimum_stock > 0 && $inventory->quantity <= $inventory->minimum_stock);
                            @endphp
                            <tr>
                                <td><span class="sku-code">{{ $variant?->sku }}</span></td>
                                <td><strong>{{ $product?->name }}</strong></td>
                                <td>{{ $product?->category?->name }}</td>
                                <td>
                                    <x-color-dot :hex="$color?->hex_code" :name="$color?->name ?? '-'" />
                                </td>
                                <td>{{ $variant?->size?->name }}</td>
                                <td>{{ $inventory->store?->name }}</td>
                                <td class="qty-cell {{ $inventory->quantity === 0 ? 'qty-zero' : '' }}">
                                    {{ number_format($inventory->quantity) }}
                                </td>
                                <td>
                                    @if ($isUrgent)
                                        <x-badge :variant="$meta['badge']">{{ $meta['label'] }}</x-badge>
                                    @else
                                        <x-badge variant="success">{{ __('ui.status.available') }}</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $inventories->links() }}
        @endif
    </x-section-card>
@endsection
