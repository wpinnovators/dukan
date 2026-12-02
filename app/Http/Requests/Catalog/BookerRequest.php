<?php

namespace App\Http\Requests\Catalog;

use App\Http\Requests\Concerns\ValidatesImages;
use App\Models\Booker;
use App\Models\Brand;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class BookerRequest extends CatalogRequest
{
    use ValidatesImages;

    protected function modelClass(): string
    {
        return Booker::class;
    }

    protected function routeKey(): string
    {
        return 'booker';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'company' => ['nullable', 'string', 'max:255'],
            'visit_days' => ['required', 'array', 'min:1'],
            'visit_days.*' => ['integer', 'between:0,6', 'distinct'],
            'brand_ids' => ['sometimes', 'array'],
            'brand_ids.*' => ['integer', Rule::exists(Brand::class, 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->imageRules(['avatar']),
        ];
    }

    /**
     * Visit days are stored as integers so JSON "contains" lookups match (forms send strings).
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('visit_days'))) {
            $this->merge([
                'visit_days' => array_map(
                    fn ($day) => is_numeric($day) ? (int) $day : $day,
                    array_values($this->input('visit_days')),
                ),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'visit_days.required' => __('Choose at least one visit day.'),
        ];
    }
}
