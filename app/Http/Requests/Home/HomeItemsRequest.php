<?php

namespace App\Http\Requests\Home;

use App\Enums\Permission;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HomeItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::RecordHomeItems->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'requested_by' => ['required', 'string', 'max:100'],
            'expense_date' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit' => ['nullable', Rule::in(['piece', 'unit'])],
        ];
    }
}
