<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageSettings->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cash_denominations' => ['sometimes', 'array', 'min:1'],
            'cash_denominations.*' => ['integer', 'min:1', 'max:100000', 'distinct'],
            'opening_savings' => ['sometimes', 'numeric', 'min:0', 'max:999999999'],
            'monthly_home_allowance' => ['sometimes', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    /**
     * Validated values normalized for storage.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $values = $this->validated();

        if (isset($values['cash_denominations'])) {
            $values['cash_denominations'] = collect((array) $values['cash_denominations'])->map(fn ($value) => (int) $value)->sortDesc()->values()->all();
        }

        foreach (['opening_savings', 'monthly_home_allowance'] as $key) {
            if (isset($values[$key])) {
                $values[$key] = (float) $values[$key];
            }
        }

        return $values;
    }
}
