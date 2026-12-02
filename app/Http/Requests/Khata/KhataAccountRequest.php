<?php

namespace App\Http\Requests\Khata;

use App\Http\Requests\Concerns\ValidatesImages;
use App\Models\KhataAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KhataAccountRequest extends FormRequest
{
    use ValidatesImages;

    public function authorize(): bool
    {
        $account = $this->route('khata_account');

        return $account instanceof KhataAccount
            ? $this->user()->can('update', $account)
            : $this->user()->can('create', KhataAccount::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->route('khata_account');

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/', Rule::unique(KhataAccount::class)->ignore($account instanceof KhataAccount ? $account : null)],
            'address' => ['nullable', 'string', 'max:255'],
            'monthly_limit' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'payment_day' => ['required', 'integer', 'between:1,31'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->imageRules(['avatar', 'cnic_front', 'cnic_back']),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid phone number, e.g. 03001234567.'),
            'phone.unique' => __('A khata account with this phone number already exists.'),
        ];
    }
}
