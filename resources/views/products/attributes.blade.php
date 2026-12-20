@extends('layouts.app')

@section('title', 'Catalog Attributes')
@section('page-title', 'Catalog Attributes')
@section('page-subtitle', 'Add new categories, colors, and sizes to keep the catalog extensible')

@section('content')
    <div style="margin-bottom: 16px;">
        <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">Back to Products</a>
    </div>

    <div class="two-col-grid">
        <x-section-card title="Product Categories ({{ $categories->count() }})" subtitle="Top-level sandal classifications">
            <form method="POST" action="{{ route('catalog-attributes.categories.store') }}" style="margin-bottom: 16px;">
                @csrf
                <div class="form-group">
                    <label for="cat_name" class="form-label">Category Name</label>
                    <input id="cat_name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required placeholder="e.g. Wedges">
                </div>
                <div class="form-group">
                    <label for="cat_desc" class="form-label">Description (optional)</label>
                    <input id="cat_desc" type="text" name="description" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Add Category</button>
            </form>

            <div class="breakdown-list">
                @foreach ($categories as $category)
                    <div class="breakdown-item">
                        <div>
                            <div class="breakdown-title">{{ $category->name }}</div>
                            <div class="breakdown-meta">{{ $category->slug }}</div>
                        </div>
                        <x-badge variant="neutral">{{ $category->products_count }} models</x-badge>
                    </div>
                @endforeach
            </div>
        </x-section-card>

        <x-section-card title="Sizes ({{ $sizes->count() }})" subtitle="Ordered numeric sandal sizes">
            <form method="POST" action="{{ route('catalog-attributes.sizes.store') }}" style="margin-bottom: 16px;">
                @csrf
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="size_name" class="form-label">Size Label</label>
                        <input id="size_name" type="text" name="name" class="form-control" required placeholder="e.g. 43">
                    </div>
                    <div class="form-group">
                        <label for="sort_order" class="form-label">Sort Order (optional)</label>
                        <input id="sort_order" type="number" name="sort_order" min="1" class="form-control" placeholder="Auto">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Add Size</button>
            </form>

            <div class="breakdown-list">
                @foreach ($sizes as $size)
                    <div class="breakdown-item">
                        <div>
                            <div class="breakdown-title">Size {{ $size->name }}</div>
                            <div class="breakdown-meta">Order #{{ $size->sort_order }}</div>
                        </div>
                        <x-badge variant="neutral">{{ $size->variants_count }} variants</x-badge>
                    </div>
                @endforeach
            </div>
        </x-section-card>
    </div>

    <x-section-card title="Colors ({{ $colors->count() }})" subtitle="Master color definitions with short SKU codes">
        <form method="POST" action="{{ route('catalog-attributes.colors.store') }}" class="filter-form">
            <div>
                <label for="color_name" class="form-label">Color Name</label>
                <input id="color_name" type="text" name="name" class="form-control" required placeholder="e.g. Maroon">
            </div>
            <div>
                <label for="color_code" class="form-label">Color Code (SKU)</label>
                <input id="color_code" type="text" name="code" class="form-control" required placeholder="e.g. MRN">
            </div>
            <div>
                <label for="hex_code" class="form-label">Hex Swatch (optional)</label>
                <input id="hex_code" type="text" name="hex_code" class="form-control" placeholder="#800000">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Add Color</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Color</th>
                        <th>Code</th>
                        <th>Hex</th>
                        <th>Variants Using Color</th>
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
