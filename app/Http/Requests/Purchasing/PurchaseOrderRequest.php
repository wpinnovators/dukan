<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\Permission;
use App\Models\Booker;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManagePurchasing->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'booker_id' => ['required', 'integer', Rule::exists(Booker::class, 'id')],
            'order_date' => ['nullable', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'items.*.quantity_units' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    /**
     * Every product must belong to one of the booker's brands.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $brandIds = Booker::findOrFail($this->integer('booker_id'))->brands()->pluck('brands.id');
                $products = Product::query()->whereIn('id', collect((array) $this->input('items'))->pluck('product_id'))->pluck('brand_id', 'id');

                foreach ($this->input('items') as $index => $item) {
                    if (! $brandIds->contains($products[$item['product_id']] ?? null)) {
                        $validator->errors()->add("items.{$index}.product_id", __('This product is not from one of the booker\'s brands.'));
                    }
                }
            },
        ];
    }
}
