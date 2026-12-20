@extends('layouts.app')

@section('title', $product->name.' | '.__('ui.table.variants'))
@section('page-title', $product->name)
@section('page-subtitle', ($product->category?->name ?? 'Category').' · Code '.$product->code)

@section('content')
    <x-section-card title="Generate Valid Variants" subtitle="Select only colors and sizes available for this model; existing combinations are skipped automatically">
        <x-slot:actions>
            <div class="header-actions">
                <a href="{{ route('products.edit', $product) }}" class="btn btn-secondary btn-sm">{{ __('ui.actions.edit') }}</a>
                <form
                    method="POST"
                    action="{{ route('products.destroy', $product) }}"
                    data-confirm="{{ __('ui.confirm.delete_product', ['name' => $product->name]) }}"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.actions.delete') }}</button>
                </form>
                <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">{{ __('ui.nav.products') }}</a>
            </div>
        </x-slot:actions>

        <form method="POST" action="{{ route('products.variants.store', $product) }}">
            @csrf

            <div class="form-group">
                <div class="form-label">Select Colors</div>
                <div class="checkbox-grid">
                    @foreach ($colors as $color)
                        <label class="checkbox-chip">
                            <input
                                type="checkbox"
                                name="color_ids[]"
                                value="{{ $color->id }}"
                                {{ in_array((string) $color->id, array_map('strval', old('color_ids', [])), true) ? 'checked' : '' }}
                            >
                            <x-color-dot :hex="$color->hex_code" :name="$color->name" />
                        </label>
                    @endforeach
                </div>
                @error('color_ids')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <div class="form-label">Select Sizes</div>
                <div class="checkbox-grid">
                    @foreach ($sizes as $size)
                        <label class="checkbox-chip">
                            <input
                                type="checkbox"
                                name="size_ids[]"
                                value="{{ $size->id }}"
                                {{ in_array((string) $size->id, array_map('strval', old('size_ids', [])), true) ? 'checked' : '' }}
                            >
                            <span>Size {{ $size->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('size_ids')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary">Generate Selected Variants</button>
        </form>
    </x-section-card>

    <x-section-card
        title="Existing Variants ({{ number_format($variants->count()) }})"
        subtitle="Each newly generated variant initializes zero-quantity inventory records at Toko Barito and Toko Kerobokan"
    >
        @if ($variants->isEmpty())
            <x-empty-state
                title="No variants generated yet"
                message="Use the color and size selectors above to generate valid variants for this model."
            />
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Color</th>
                            <th>Size</th>
                            @foreach ($stores as $store)
                                <th>{{ $store->name }}</th>
                            @endforeach
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($variants as $variant)
                            @php
                                $storeMap = $variant->inventories->keyBy('store_id');
                            @endphp
                            <tr>
                                <td><span class="sku-code">{{ $variant->sku }}</span></td>
                                <td>
                                    <x-color-dot :hex="$variant->color?->hex_code" :name="$variant->color?->name ?? '-'" />
                                </td>
                                <td>{{ $variant->size?->name }}</td>
                                @foreach ($stores as $store)
                                    @php
                                        $qty = (int) ($storeMap->get($store->id)?->quantity ?? 0);
                                    @endphp
                                    <td class="qty-cell {{ $qty === 0 ? 'qty-zero' : '' }}">
                                        {{ number_format($qty) }}
                                    </td>
                                @endforeach
                                <td>
                                    <x-badge :variant="$variant->is_active ? 'success' : 'neutral'">
                                        {{ $variant->is_active ? 'Active' : 'Inactive' }}
                                    </x-badge>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <form method="POST" action="{{ route('variants.toggle-status', $variant) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ $variant->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('variants.destroy', $variant) }}"
                                            data-confirm="{{ __('ui.confirm.delete_variant', ['sku' => $variant->sku]) }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.actions.remove') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-section-card>
@endsection
