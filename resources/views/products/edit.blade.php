@extends('layouts.app')

@section('title', __('ui.forms.update_product_title'))
@section('page-title', __('ui.forms.update_product_title'))
@section('page-subtitle', $product->name.' · '.$product->code)

@section('content')
    <div class="form-shell">
        <x-section-card :title="__('ui.forms.update_product_title')" :subtitle="__('ui.forms.update_product_sub')">
            <x-slot:actions>
                <a href="{{ route('products.show', $product) }}" class="btn btn-secondary btn-sm">{{ __('ui.forms.view_variants') }}</a>
            </x-slot:actions>

            <form method="POST" action="{{ route('products.update', $product) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="product_category_id" class="form-label">{{ __('ui.table.category') }}</label>
                    <select id="product_category_id" name="product_category_id" class="form-control @error('product_category_id') is-invalid @enderror" @error('product_category_id') aria-invalid="true" aria-describedby="product_category_id-error" @enderror required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('product_category_id', $product->product_category_id) === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_category_id')
                        <div id="product_category_id-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="name" class="form-label">{{ __('ui.forms.model_name') }}</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror required>
                        @error('name')
                            <div id="name-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="code" class="form-label">{{ __('ui.forms.model_code') }}</label>
                        <input id="code" type="text" name="code" value="{{ old('code', $product->code) }}" class="form-control @error('code') is-invalid @enderror" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror required>
                        @error('code')
                            <div id="code-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">{{ __('ui.forms.description_optional') }}</label>
                    <input id="description" type="text" name="description" value="{{ old('description', $product->description) }}" class="form-control @error('description') is-invalid @enderror" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>
                    @error('description')
                        <div id="description-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ? '1' : '0') === '1' ? 'checked' : '' }}>
                        <span>{{ __('ui.forms.model_active') }}</span>
                    </label>
                </div>

                <div class="action-row">
                    <button type="submit" class="btn btn-primary">{{ __('ui.forms.save_changes') }}</button>
                    <a href="{{ route('products.show', $product) }}" class="btn btn-secondary">{{ __('ui.actions.cancel') }}</a>
                </div>
            </form>
        </x-section-card>
    </div>
@endsection
