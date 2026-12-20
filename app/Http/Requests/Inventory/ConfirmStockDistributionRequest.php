<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmStockDistributionRequest extends FormRequest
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
            'received_at' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:stock_distribution_items,id'],
            'items.*.quantity_received' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
