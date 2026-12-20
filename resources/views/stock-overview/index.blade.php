@extends('layouts.app')

@section('title', __('ui.pages.stock_overview_title'))
@section('page-title', __('ui.pages.stock_overview_title'))
@section('page-subtitle', __('ui.pages.stock_overview_subtitle'))

@section('content')
    <div class="kpi-strip" aria-label="{{ __('ui.pages.stock_overview_title') }}">
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.tracked_rows') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['tracked_rows']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.total_stock_units') }}</div>
            <div class="kpi-strip-value">{{ number_format($stats['total_units']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.out_of_stock_rows') }}</div>
            <div class="kpi-strip-value qty-negative">{{ number_format($stats['out_of_stock']) }}</div>
        </div>
        <div class="kpi-strip-item">
            <div class="kpi-strip-label">{{ __('ui.kpi.low_stock_alerts') }}</div>
            <div class="kpi-strip-value priority-medium-value">{{ number_format($stats['low_stock']) }}</div>
        </div>
    </div>

    <x-section-card :title="__('ui.pages.stock_matrix')" :subtitle="__('ui.forms.stock_matrix_sub')">
        <form method="GET" action="{{ route('stock-overview.index') }}" class="filter-form-wide">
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
                <label for="product_id" class="form-label">{{ __('ui.filters.model') }}</label>
                <select id="product_id" name="product_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_models') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" {{ $filters['product_id'] === $product->id ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="color_id" class="form-label">{{ __('ui.filters.color') }}</label>
                <select id="color_id" name="color_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_colors') }}</option>
                    @foreach ($colors as $color)
                        <option value="{{ $color->id }}" {{ $filters['color_id'] === $color->id ? 'selected' : '' }}>
                            {{ $color->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="size_id" class="form-label">{{ __('ui.filters.size') }}</label>
                <select id="size_id" name="size_id" class="form-control">
                    <option value="">{{ __('ui.filters.all_sizes') }}</option>
                    @foreach ($sizes as $size)
                        <option value="{{ $size->id }}" {{ $filters['size_id'] === $size->id ? 'selected' : '' }}>
                            {{ $size->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="stock_state" class="form-label">{{ __('ui.filters.stock_state') }}</label>
                <select id="stock_state" name="stock_state" class="form-control">
                    <option value="all" {{ $filters['stock_state'] === 'all' ? 'selected' : '' }}>{{ __('ui.filters.all_states') }}</option>
                    <option value="zero" {{ $filters['stock_state'] === 'zero' ? 'selected' : '' }}>{{ __('ui.filters.state_zero') }}</option>
                    <option value="low" {{ $filters['stock_state'] === 'low' ? 'selected' : '' }}>{{ __('ui.filters.state_low') }}</option>
                    <option value="available" {{ $filters['stock_state'] === 'available' ? 'selected' : '' }}>{{ __('ui.filters.state_available') }}</option>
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
                @if ($filters['store_id'] || $filters['category_id'] || $filters['product_id'] || $filters['color_id'] || $filters['size_id'] || $filters['stock_state'] !== 'all' || $filters['search'])
                    <a href="{{ route('stock-overview.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($inventories->isEmpty())
            <x-empty-state
                :title="__('ui.forms.no_stock_rows_title')"
                :message="__('ui.forms.no_stock_rows_message')"
            >
                <x-slot:action>
                    <a href="{{ route('stock-overview.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.reset') }}</a>
                </x-slot:action>
            </x-empty-state>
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
                            <th>{{ __('ui.table.minimum_stock') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($inventories as $inventory)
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
                                <td class="qty-cell {{ $isOut ? 'qty-zero' : '' }}">
                                    {{ number_format($inventory->quantity) }}
                                </td>
                                <td>
                                    @if (auth()->user()?->canOperateStore($inventory->store_id))
                                        <form method="POST" action="{{ route('stock-overview.minimum-stock', $inventory) }}" class="inline-number-form">
                                            @csrf
                                            @method('PATCH')
                                            <label class="sr-only" for="min-{{ $inventory->id }}">Minimum stock for {{ $variant?->sku }}</label>
                                            <input
                                                id="min-{{ $inventory->id }}"
                                                type="number"
                                                name="minimum_stock"
                                                value="{{ $inventory->minimum_stock }}"
                                                min="0"
                                                max="100000"
                                                class="form-control form-control-compact"
                                            >
                                            <button type="submit" class="btn btn-secondary btn-sm">{{ __('ui.actions.save') }}</button>
                                        </form>
                                    @else
                                        {{ number_format($inventory->minimum_stock) }}
                                    @endif
                                </td>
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
            </div>

            {{ $inventories->links() }}
        @endif
    </x-section-card>
@endsection
