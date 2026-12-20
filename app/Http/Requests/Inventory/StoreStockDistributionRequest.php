<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockDistributionRequest extends FormRequest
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
            'source_store_id' => ['required', 'integer', 'exists:stores,id'],
            'destination_store_id' => ['required', 'integer', 'exists:stores,id', 'different:source_store_id'],
            'sent_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity_sent' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination_store_id.different' => 'Destination store must be different from the source store.',
            'items.required' => 'Please add at least one product variant to transfer.',
            'items.min' => 'Please add at least one product variant to transfer.',
            'items.*.product_variant_id.required' => 'Please select a product variant for each row.',
            'items.*.product_variant_id.distinct' => 'Each product variant may only appear once in a distribution.',
            'items.*.quantity_sent.required' => 'Please enter a quantity to send for each row.',
            'items.*.quantity_sent.min' => 'Transfer quantity must be at least 1.',
        ];
    }
}
