<?php

namespace App\Http\Requests\Khata;

use App\Enums\KhataEntryType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Models\KhataAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KhataEntryRequest extends FormRequest
{
    /**
     * Credits and payments: anyone managing khata. Adjustments: administrators only.
     */
    public function authorize(): bool
    {
        /** @var KhataAccount $account */
        $account = $this->route('khata_account');

        if ($this->input('type') === KhataEntryType::Adjustment->value && ! $this->user()->can(Permission::DeleteRecords->value)) {
            return false;
        }

        return $this->user()->can('update', $account);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isAdjustment = $this->input('type') === KhataEntryType::Adjustment->value;

        return [
            'type' => ['required', Rule::enum(KhataEntryType::class)],
            'amount' => ['required', 'numeric', 'not_in:0', 'max:99999999', 'min:'.($isAdjustment ? '-99999999' : '0.01')],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', Rule::requiredIf($isAdjustment), 'string', 'max:255'],
            'entry_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
