<?php

namespace App\Http\Requests\Inventory;

use App\Models\Inventory;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMinimumStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! ($user?->can('operate', Inventory::class) ?? false)) {
            return false;
        }

        /** @var Inventory|null $inventory */
        $inventory = $this->route('inventory');

        return $inventory === null || $user->canOperateStore($inventory->store_id);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
