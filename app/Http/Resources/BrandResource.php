<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesNestedResources;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Brand
 */
class BrandResource extends JsonResource
{
    use ResolvesNestedResources;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'company' => $this->company,
            'phone' => $this->phone,
            'logo_url' => $this->publicImageUrl('logo'),
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'products_count' => $this->whenCounted('products'),
            'bookers' => $this->nested('bookers', BookerResource::class, $request),
            'suppliers' => $this->nested('suppliers', SupplierResource::class, $request),
        ];
    }
}
