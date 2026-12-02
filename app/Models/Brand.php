<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Searchable;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
 * @property-read string|null $balance Amount owed (only when selected via withBalance())
 */
#[Fillable(['name', 'company', 'phone', 'notes', 'is_active'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory, HasImages, Searchable;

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

    /**
     * @return array<string, array{column: string, disk: string}>
     */
    public function imageFields(): array
    {
        return [
            'logo' => ['column' => 'logo_path', 'disk' => 'public'],
        ];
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

    /**
     * @return HasMany<BrandLedgerEntry, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(BrandLedgerEntry::class);
    }

    /**
     * Add a `balance` column: bills and adjustments minus payments (what the shop owes the brand).
     *
     * @param  Builder<Brand>  $query
     */
    public function scopeWithBalance(Builder $query): void
    {
        $query->addSelect([
            'balance' => BrandLedgerEntry::query()
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'payment' THEN -amount ELSE amount END), 0)")
                ->whereColumn('brand_id', 'brands.id'),
        ]);
    }

    /**
     * The amount currently owed to this brand.
     */
    public function outstandingBalance(): float
    {
        return (float) $this->ledgerEntries()
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'payment' THEN -amount ELSE amount END), 0) as balance")
            ->value('balance');
    }
}
