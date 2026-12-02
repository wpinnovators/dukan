<?php

namespace App\Http\Requests\Catalog;

use App\Http\Requests\Concerns\ValidatesImages;
use App\Models\Brand;
use App\Models\Supplier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class SupplierRequest extends CatalogRequest
{
    use ValidatesImages;

    protected function modelClass(): string
    {
        return Supplier::class;
    }

    protected function routeKey(): string
    {
        return 'supplier';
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
            'brand_ids' => ['sometimes', 'array'],
            'brand_ids.*' => ['integer', Rule::exists(Brand::class, 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->imageRules(['avatar']),
        ];
    }
}
