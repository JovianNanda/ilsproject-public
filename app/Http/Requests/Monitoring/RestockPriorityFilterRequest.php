<?php

namespace App\Http\Requests\Monitoring;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RestockPriorityFilterRequest extends FormRequest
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
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'priority' => ['nullable', 'string', Rule::in(['all', 'high', 'medium', 'low'])],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
