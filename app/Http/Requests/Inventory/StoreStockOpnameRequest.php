<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-stock-operations') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.physical_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Please add at least one product variant to count.',
            'items.min' => 'Please add at least one product variant to count.',
            'items.*.product_variant_id.required' => 'Please select a product variant for each row.',
            'items.*.product_variant_id.distinct' => 'Each product variant may only appear once in an opname session.',
            'items.*.physical_quantity.required' => 'Please enter a physical count for each row.',
            'items.*.physical_quantity.min' => 'Physical count cannot be negative.',
        ];
    }
}
