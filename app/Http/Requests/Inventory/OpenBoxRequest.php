<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Permission;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OpenBoxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::OpenBox->value);
    }

    /**
     * Identify the product by id or by scanning a barcode.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required_without:barcode', 'nullable', 'integer', Rule::exists(Product::class, 'id')],
            'barcode' => ['required_without:product_id', 'nullable', 'string', 'max:64'],
            'units' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Resolve the product from the id or barcode (validation has passed).
     */
    public function product(): ?Product
    {
        if ($this->filled('product_id')) {
            return Product::find($this->integer('product_id'));
        }

        return Product::findByBarcode($this->string('barcode')->toString());
    }
}
