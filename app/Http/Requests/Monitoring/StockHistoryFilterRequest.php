<?php

namespace App\Http\Requests\Monitoring;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockHistoryFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-monitoring') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'movement_type' => ['nullable', 'string', Rule::enum(StockMovementType::class)],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
