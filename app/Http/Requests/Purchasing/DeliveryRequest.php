<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\Permission;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryRequest extends FormRequest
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
            'purchase_order_id' => ['nullable', 'integer', Rule::exists(PurchaseOrder::class, 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists(Supplier::class, 'id')],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'received_on' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'items.*.quantity_units' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }
}
