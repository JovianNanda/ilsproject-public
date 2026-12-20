<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockReceivingRequest extends FormRequest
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
            'received_at' => ['required', 'date'],
            'source_note' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Please add at least one product variant to receive.',
            'items.min' => 'Please add at least one product variant to receive.',
            'items.*.product_variant_id.required' => 'Please select a product variant for each row.',
            'items.*.product_variant_id.distinct' => 'Each product variant may only appear once in a receiving batch.',
            'items.*.quantity.required' => 'Please enter a received quantity for each row.',
            'items.*.quantity.min' => 'Received quantity must be at least 1.',
        ];
    }
}
