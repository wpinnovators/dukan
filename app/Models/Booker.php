<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Searchable;
use Carbon\CarbonInterface;
use Database\Factories\BookerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A brand's order-taker who visits the shop on fixed weekdays.
 *
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $company
 * @property list<int> $visit_days Weekdays as Carbon dayOfWeek (0 = Sunday … 6 = Saturday)
 * @property string|null $notes
 * @property bool $is_active
 */
#[Fillable(['name', 'phone', 'company', 'visit_days', 'notes', 'is_active'])]
class Booker extends Model
{
    /** @use HasFactory<BookerFactory> */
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
            'visit_days' => 'array',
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

    /**
     * Bookers who visit on the given weekday.
     *
     * @param  Builder<Booker>  $query
     */
    public function scopeVisitingOn(Builder $query, int $dayOfWeek): void
    {
        $query->whereJsonContains('visit_days', $dayOfWeek);
    }

    /**
     * Whole days from $from until this booker's next visit after that date (1–7).
     */
    public function daysUntilNextVisit(CarbonInterface $from): int
    {
        $days = collect($this->visit_days)->map(fn (int $day) => (int) $day);

        if ($days->isEmpty()) {
            return 7;
        }

        for ($offset = 1; $offset <= 7; $offset++) {
            if ($days->contains($from->addDays($offset)->dayOfWeek)) {
                return $offset;
            }
        }

        return 7;
    }
}
