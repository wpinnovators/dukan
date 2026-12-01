<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Permission;
use App\Enums\StockMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::AdjustStock->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(StockMovementType::class)->only([
                StockMovementType::Opening, StockMovementType::Adjustment, StockMovementType::Return,
            ])],
            'units' => ['nullable', 'integer', 'between:-100000,100000'],
            'pieces' => ['nullable', 'integer', 'between:-1000000,1000000'],
            'note' => ['nullable', 'required_if:type,adjustment', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ((int) $this->input('units') === 0 && (int) $this->input('pieces') === 0) {
                    $validator->errors()->add('units', __('Enter a quantity in units or pieces.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required_if' => __('Explain why the stock is being adjusted.'),
        ];
    }
}
