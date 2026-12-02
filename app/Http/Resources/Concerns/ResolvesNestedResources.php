<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;
use Illuminate\Support\Collection;

/**
 * Nested resources must be resolved to plain arrays. Left as resource objects, Inertia
 * serializes them through toResponse(), which wraps them as {"data": ...} and breaks the
 * admin pages (the API output is identical either way).
 */
trait ResolvesNestedResources
{
    /**
     * A loaded relation rendered with the given resource, or omitted when not loaded.
     *
     * @param  class-string<JsonResource>  $resource
     */
    protected function nested(string $relation, string $resource, Request $request): mixed
    {
        return $this->whenLoaded($relation, fn () => static::resolveNested($this->resource->getRelation($relation), $resource, $request));
    }

    /**
     * Resolve a model or collection with the given resource class.
     *
     * @param  class-string<JsonResource>  $resource
     */
    protected static function resolveNested(mixed $value, string $resource, Request $request): mixed
    {
        return match (true) {
            $value === null, $value instanceof MissingValue => null,
            $value instanceof Collection => $resource::collection($value)->resolve($request),
            $value instanceof Model => (new $resource($value))->resolve($request),
            default => $value,
        };
    }
}
