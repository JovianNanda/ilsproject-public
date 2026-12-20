<?php

namespace App\Http\Requests\Inventory;

use App\Enums\StockDistributionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockDistributionFilterRequest extends FormRequest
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
            'source_store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'destination_store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'status' => ['nullable', 'string', Rule::enum(StockDistributionStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
