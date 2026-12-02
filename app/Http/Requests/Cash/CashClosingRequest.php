<?php

namespace App\Http\Requests\Cash;

use App\Enums\Permission;
use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CashClosingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::SubmitCash->value);
    }

    /**
     * `counts` maps each note to how many were counted, e.g. {"5000": 2, "1000": 14, "10": 37}.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'closing_date' => ['required', 'date', 'before_or_equal:today'],
            'counts' => ['present', 'array:'.implode(',', Setting::denominations())],
            'counts.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'coins_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'kept_in_shop' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'counts.array' => __('Count only these notes: :notes.', ['notes' => implode(', ', Setting::denominations())]),
        ];
    }

    /**
     * Note counts keyed by denomination (missing notes count as zero).
     *
     * @return array<int, int>
     */
    public function counts(): array
    {
        $counts = [];

        foreach ((array) $this->validated('counts', []) as $denomination => $count) {
            $counts[(int) $denomination] = (int) $count;
        }

        return $counts;
    }
}
