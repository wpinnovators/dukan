<?php

namespace App\Http\Requests\Catalog;

use App\Http\Requests\Concerns\ValidatesImages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ProductRequest extends CatalogRequest
{
    use ValidatesImages;

    protected function modelClass(): string
    {
        return Product::class;
    }

    protected function routeKey(): string
    {
        return 'product';
    }

    /**
     * A barcode must be unique across both the piece and the box barcode columns.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->catalogModel();

        return [
            'brand_id' => ['required', 'integer', Rule::exists(Brand::class, 'id')],
            'category_id' => ['nullable', 'integer', Rule::exists(Category::class, 'id')],
            'unit_id' => ['required', 'integer', Rule::exists(Unit::class, 'id')],
            'name' => ['required', 'string', 'max:255'],
            'name_ur' => ['nullable', 'string', 'max:255'],
            'barcode' => [
                'nullable', 'string', 'max:64', 'different:unit_barcode',
                Rule::unique(Product::class, 'barcode')->ignore($product),
                Rule::unique(Product::class, 'unit_barcode')->ignore($product),
            ],
            'unit_barcode' => [
                'nullable', 'string', 'max:64',
                Rule::unique(Product::class, 'unit_barcode')->ignore($product),
                Rule::unique(Product::class, 'barcode')->ignore($product),
            ],
            'pieces_per_unit' => ['required', 'integer', 'min:1', 'max:10000'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'reorder_level_units' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->imageRules(['image']),
        ];
    }
}
