<?php

namespace App\Http\Requests\Home;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HomeCashRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::WithdrawHomeCash->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'requested_by' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'expense_date' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
