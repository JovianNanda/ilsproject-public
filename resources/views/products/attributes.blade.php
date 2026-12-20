@extends('layouts.app')

@section('title', __('ui.forms.attributes_title'))
@section('page-title', __('ui.forms.attributes_title'))
@section('page-subtitle', __('ui.forms.attributes_subtitle'))

@section('content')
    <div class="mb-md">
        <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.back_to_products') }}</a>
    </div>

    <div class="two-col-grid">
        <x-section-card :title="__('ui.forms.product_categories').' ('.$categories->count().')'" subtitle="Top-level sandal classifications">
            <form method="POST" action="{{ route('catalog-attributes.categories.store') }}" class="mb-md">
                @csrf
                <div class="form-group">
                    <label for="cat_name" class="form-label">{{ __('ui.forms.category_name') }}</label>
                    <input id="cat_name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" @error('name') aria-invalid="true" aria-describedby="cat_name-error" @enderror required placeholder="e.g. Wedges">
                    @error('name')
                        <div id="cat_name-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="cat_desc" class="form-label">{{ __('ui.forms.description_optional') }}</label>
                    <input id="cat_desc" type="text" name="description" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.forms.add_category') }}</button>
            </form>

            <div class="breakdown-list">
                @foreach ($categories as $category)
                    <div class="breakdown-item">
                        <div class="min-w-0">
                            <div class="breakdown-title">{{ $category->name }}</div>
                            <div class="breakdown-meta">{{ $category->slug }}</div>
                        </div>
                        <x-badge variant="neutral">{{ __('ui.dashboard.models_count', ['count' => $category->products_count]) }}</x-badge>
                    </div>
                @endforeach
            </div>
        </x-section-card>

        <x-section-card :title="__('ui.forms.sizes').' ('.$sizes->count().')'" subtitle="Ordered numeric sandal sizes">
            <form method="POST" action="{{ route('catalog-attributes.sizes.store') }}" class="mb-md">
                @csrf
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="size_name" class="form-label">{{ __('ui.forms.size_label') }}</label>
                        <input id="size_name" type="text" name="name" class="form-control" required placeholder="e.g. 43">
                    </div>
                    <div class="form-group">
                        <label for="sort_order" class="form-label">{{ __('ui.forms.sort_order_optional') }}</label>
                        <input id="sort_order" type="number" name="sort_order" min="1" class="form-control" placeholder="Auto">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('ui.forms.add_size') }}</button>
            </form>

            <div class="breakdown-list">
                @foreach ($sizes as $size)
                    <div class="breakdown-item">
                        <div class="min-w-0">
                            <div class="breakdown-title">{{ __('ui.table.size') }} {{ $size->name }}</div>
                            <div class="breakdown-meta">#{{ $size->sort_order }}</div>
                        </div>
                        <x-badge variant="neutral">{{ $size->variants_count }} {{ __('ui.table.variants') }}</x-badge>
                    </div>
                @endforeach
            </div>
        </x-section-card>
    </div>

    <x-section-card :title="__('ui.forms.colors').' ('.$colors->count().')'" subtitle="Master color definitions with short SKU codes">
        <form method="POST" action="{{ route('catalog-attributes.colors.store') }}" class="filter-form">
            <div>
                <label for="color_name" class="form-label">{{ __('ui.forms.color_name') }}</label>
                <input id="color_name" type="text" name="name" class="form-control" required placeholder="e.g. Maroon">
            </div>
            <div>
                <label for="color_code" class="form-label">{{ __('ui.forms.color_code_sku') }}</label>
                <input id="color_code" type="text" name="code" class="form-control" required placeholder="e.g. MRN">
            </div>
            <div>
                <label for="hex_code" class="form-label">{{ __('ui.forms.hex_swatch_optional') }}</label>
                <input id="hex_code" type="text" name="hex_code" class="form-control" placeholder="#800000">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('ui.forms.add_color') }}</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('ui.table.color') }}</th>
                        <th>{{ __('ui.table.code') }}</th>
                        <th>Hex</th>
                        <th>{{ __('ui.table.variants') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($colors as $color)
                        <tr>
                            <td><x-color-dot :hex="$color->hex_code" :name="$color->name" /></td>
                            <td><span class="sku-code">{{ $color->code }}</span></td>
                            <td>{{ $color->hex_code ?? '-' }}</td>
                            <td>{{ number_format($color->variants_count) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-section-card>
@endsection
