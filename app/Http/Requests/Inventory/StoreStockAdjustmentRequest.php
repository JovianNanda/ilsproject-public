<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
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
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'direction' => ['required', 'string', Rule::in(['increase', 'decrease'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'adjusted_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.min' => 'Adjustment quantity must be at least 1.',
            'reason.required' => 'A documented reason is required for every stock adjustment.',
            'reason.min' => 'Please provide a clear reason (at least 3 characters).',
        ];
    }
}
