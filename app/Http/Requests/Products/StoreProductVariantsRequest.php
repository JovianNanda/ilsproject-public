<?php

namespace App\Http\Requests\Products;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductVariantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $product !== null && ($this->user()?->can('update', $product) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'color_ids' => ['required', 'array', 'min:1'],
            'color_ids.*' => ['integer', 'exists:colors,id'],
            'size_ids' => ['required', 'array', 'min:1'],
            'size_ids.*' => ['integer', 'exists:sizes,id'],
        ];
    }
}
