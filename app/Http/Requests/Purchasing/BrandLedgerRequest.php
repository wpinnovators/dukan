<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandLedgerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManagePayables->value);
    }

    /**
     * Payments are positive; an adjustment may be negative (reduces what is owed) but not zero.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(LedgerEntryType::class)->only([LedgerEntryType::Payment, LedgerEntryType::Adjustment])],
            'amount' => ['required', 'numeric', 'not_in:0', 'max:99999999', 'min:'.($this->input('type') === 'payment' ? '0.01' : '-99999999')],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'entry_date' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'required_if:type,adjustment', 'string', 'max:255'],
        ];
    }
}
