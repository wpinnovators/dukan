<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A product brand (e.g. Unilever, Hilal Foods).
 *
 * @property int $id
 * @property string $name
 * @property string|null $company
 * @property string|null $phone
 * @property string|null $notes
 * @property bool $is_active
 */
#[Fillable(['name', 'company', 'phone', 'notes', 'is_active'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory, Searchable;

    /**
     * Defaults matching the database, so new models serialize correctly before a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    protected function searchableColumns(): array
    {
        return ['name', 'company', 'phone'];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return BelongsToMany<Booker, $this>
     */
    public function bookers(): BelongsToMany
    {
        return $this->belongsToMany(Booker::class);
    }

    /**
     * @return BelongsToMany<Supplier, $this>
     */
    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class);
    }
}
