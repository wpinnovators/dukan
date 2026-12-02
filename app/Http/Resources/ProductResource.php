<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesNestedResources;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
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
            'name_ur' => $this->name_ur,
            'barcode' => $this->barcode,
            'unit_barcode' => $this->unit_barcode,
            'image_url' => $this->publicImageUrl('image'),
            'brand_id' => $this->brand_id,
            'category_id' => $this->category_id,
            'unit_id' => $this->unit_id,
            'pieces_per_unit' => $this->pieces_per_unit,
            'cost_price' => $this->cost_price,
            'sale_price' => $this->sale_price,
            'stock_pieces' => $this->stock_pieces,
            'stock_units' => $this->stock_units,
            'loose_pieces' => $this->loose_pieces,
            'reorder_level_units' => $this->reorder_level_units,
            'is_low_stock' => $this->reorder_level_units > 0 && $this->stock_units <= $this->reorder_level_units,
            'is_active' => $this->is_active,
            'brand' => $this->nested('brand', BrandResource::class, $request),
            'category' => $this->nested('category', CategoryResource::class, $request),
            'unit' => $this->nested('unit', UnitResource::class, $request),
        ];
    }
}
