<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Searchable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A sellable item. Stock is tracked in pieces; a unit (box/carton) holds pieces_per_unit pieces.
 *
 * @property int $id
 * @property int $brand_id
 * @property int|null $category_id
 * @property int $unit_id
 * @property string $name
 * @property string|null $name_ur
 * @property string|null $barcode Barcode printed on a single piece
 * @property string|null $unit_barcode Barcode printed on the box/carton
 * @property int $pieces_per_unit
 * @property string $cost_price Purchase price per unit
 * @property string $sale_price Selling price per piece
 * @property int $stock_pieces
 * @property int $reorder_level_units
 * @property bool $is_active
 * @property-read int $stock_units Whole units in stock
 * @property-read int $loose_pieces Pieces left over after whole units
 */
#[Fillable([
    'brand_id', 'category_id', 'unit_id', 'name', 'name_ur', 'barcode', 'unit_barcode',
    'pieces_per_unit', 'cost_price', 'sale_price', 'reorder_level_units', 'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasImages, Searchable;

    /**
     * Defaults matching the database, so new models serialize correctly before a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'pieces_per_unit' => 1,
        'cost_price' => 0,
        'sale_price' => 0,
        'stock_pieces' => 0,
        'reorder_level_units' => 0,
        'is_active' => true,
    ];

    protected function searchableColumns(): array
    {
        return ['name', 'name_ur', 'barcode', 'unit_barcode'];
    }

    /**
     * @return array<string, array{column: string, disk: string}>
     */
    public function imageFields(): array
    {
        return [
            'image' => ['column' => 'image_path', 'disk' => 'public'],
        ];
    }

    protected function casts(): array
    {
        return [
            'pieces_per_unit' => 'integer',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_pieces' => 'integer',
            'reorder_level_units' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return Attribute<int, never>
     */
    protected function stockUnits(): Attribute
    {
        return Attribute::get(fn (): int => intdiv($this->stock_pieces, max(1, $this->pieces_per_unit)));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function loosePieces(): Attribute
    {
        return Attribute::get(fn (): int => $this->stock_pieces % max(1, $this->pieces_per_unit));
    }

    /**
     * Products whose whole-unit stock is at or below the reorder level.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('reorder_level_units', '>', 0)
            ->whereRaw('stock_pieces < (reorder_level_units + 1) * pieces_per_unit');
    }

    /**
     * Find a product by its piece or box barcode.
     */
    public static function findByBarcode(string $code): ?self
    {
        return static::query()
            ->where('barcode', $code)
            ->orWhere('unit_barcode', $code)
            ->first();
    }
}
