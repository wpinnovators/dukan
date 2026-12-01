<?php

namespace App\Http\Requests\Catalog;

use App\Models\Brand;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class BrandRequest extends CatalogRequest
{
    protected function modelClass(): string
    {
        return Brand::class;
    }

    protected function routeKey(): string
    {
        return 'brand';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Brand::class)->ignore($this->catalogModel())],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
