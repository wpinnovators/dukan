<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Searchable;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A brand's delivery person / distributor.
 *
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $company
 * @property string|null $notes
 * @property bool $is_active
 */
#[Fillable(['name', 'phone', 'company', 'notes', 'is_active'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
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
            'avatar' => ['column' => 'avatar_path', 'disk' => 'public'],
        ];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Brand, $this>
     */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class);
    }
}
