<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Adds a `search()` scope over the model's searchableColumns().
 */
trait Searchable
{
    /**
     * @return list<string>
     */
    abstract protected function searchableColumns(): array;

    /**
     * @param  Builder<static>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            foreach ($this->searchableColumns() as $column) {
                $query->orWhere($column, 'like', "%{$term}%");
            }
        });
    }
}
