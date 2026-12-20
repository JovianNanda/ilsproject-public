<?php

namespace App\Http\Requests\Monitoring;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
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
            'report_type' => ['nullable', 'string', Rule::in(['stock_summary', 'stock_movements', 'restock_priority'])],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'stock_state' => ['nullable', 'string', Rule::in(['all', 'zero', 'low', 'available'])],
            'movement_type' => ['nullable', 'string', Rule::enum(StockMovementType::class)],
            'priority' => ['nullable', 'string', Rule::in(['all', 'high', 'medium', 'low'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }
}
