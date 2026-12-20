@extends('layouts.app')

@section('title', __('ui.pages.products_title'))
@section('page-title', __('ui.pages.products_title'))
@section('page-subtitle', __('ui.pages.products_subtitle'))

@section('content')
    <x-section-card :title="__('ui.forms.product_models')" :subtitle="__('ui.forms.product_models_sub')">
        <x-slot:actions>
            <div class="header-actions">
                <a href="{{ route('catalog-attributes.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.manage_attributes') }}</a>
                <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.add_product') }}</a>
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('products.index') }}" class="filter-form">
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
                <label for="status" class="form-label">{{ __('ui.filters.status') }}</label>
                <select id="status" name="status" class="form-control">
                    <option value="">{{ __('ui.filters.all_statuses') }}</option>
                    <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>{{ __('ui.status.active') }}</option>
                    <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>{{ __('ui.status.inactive') }}</option>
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
                    placeholder="{{ __('ui.filters.search_model_placeholder') }}"
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.actions.apply_filter') }}</button>
                @if ($filters['category_id'] || $filters['status'] || $filters['search'])
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($products->isEmpty())
            <x-empty-state
                :title="__('ui.empty.no_products_title')"
                :message="__('ui.empty.no_products_message')"
            >
                <x-slot:action>
                    <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">{{ __('ui.actions.add_product') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.table.code') }}</th>
                            <th>{{ __('ui.table.model_name') }}</th>
                            <th>{{ __('ui.table.category') }}</th>
                            <th>{{ __('ui.table.variants') }}</th>
                            <th>{{ __('ui.table.total_stock') }}</th>
                            <th>{{ __('ui.table.status') }}</th>
                            <th>{{ __('ui.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td><span class="sku-code">{{ $product->code }}</span></td>
                                <td>
                                    <a href="{{ route('products.show', $product) }}" class="table-link">
                                        {{ $product->name }}
                                    </a>
                                </td>
                                <td>{{ $product->category?->name }}</td>
                                <td>{{ number_format($product->variants_count) }}</td>
                                <td class="qty-cell {{ (int) $product->total_stock === 0 ? 'qty-zero' : '' }}">
                                    {{ number_format((int) $product->total_stock) }}
                                </td>
                                <td>
                                    <x-badge :variant="$product->is_active ? 'success' : 'neutral'">
                                        {{ $product->is_active ? __('ui.status.active') : __('ui.status.inactive') }}
                                    </x-badge>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <a href="{{ route('products.show', $product) }}" class="btn btn-primary btn-sm">{{ __('ui.actions.variants') }}</a>
                                        <a href="{{ route('products.edit', $product) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.edit') }}</a>
                                        <form method="POST" action="{{ route('products.toggle-status', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ $product->is_active ? __('ui.actions.deactivate') : __('ui.actions.activate') }}
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('products.destroy', $product) }}"
                                            data-confirm="{{ __('ui.confirm.delete_product', ['name' => $product->name]) }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.actions.delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $products->links() }}
        @endif
    </x-section-card>
@endsection
