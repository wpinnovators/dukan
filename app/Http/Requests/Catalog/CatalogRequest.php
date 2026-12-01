<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base request for creating or updating a catalog record.
 * Authorizes "update" when the route has a bound model, otherwise "create".
 */
abstract class CatalogRequest extends FormRequest
{
    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    abstract protected function routeKey(): string;

    public function authorize(): bool
    {
        $model = $this->catalogModel();

        return $model
            ? $this->user()->can('update', $model)
            : $this->user()->can('create', $this->modelClass());
    }

    /**
     * The model being updated, or null when creating.
     */
    protected function catalogModel(): ?Model
    {
        $model = $this->route($this->routeKey());

        return $model instanceof Model ? $model : null;
    }
}
