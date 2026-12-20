@extends('layouts.app')

@section('title', 'Edit Product Model')
@section('page-title', 'Edit Product Model')
@section('page-subtitle', $product->name.' · '.$product->code)

@section('content')
    <div class="placeholder-box">
        <x-section-card title="Update Product Model" subtitle="Edit category, model name, SKU prefix code, or active state">
            <x-slot:actions>
                <a href="{{ route('products.show', $product) }}" class="btn btn-secondary btn-sm">View Variants</a>
            </x-slot:actions>

            <form method="POST" action="{{ route('products.update', $product) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="product_category_id" class="form-label">Category</label>
                    <select id="product_category_id" name="product_category_id" class="form-control @error('product_category_id') is-invalid @enderror" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('product_category_id', $product->product_category_id) === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_category_id')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="name" class="form-label">Model Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="code" class="form-label">Model Code</label>
                        <input id="code" type="text" name="code" value="{{ old('code', $product->code) }}" class="form-control @error('code') is-invalid @enderror" required>
                        @error('code')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description (optional)</label>
                    <input id="description" type="text" name="description" value="{{ old('description', $product->description) }}" class="form-control @error('description') is-invalid @enderror">
                    @error('description')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ? '1' : '0') === '1' ? 'checked' : '' }}>
                        <span>Model is active</span>
                    </label>
                </div>

                <div class="action-row">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('products.show', $product) }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </x-section-card>
    </div>
@endsection
