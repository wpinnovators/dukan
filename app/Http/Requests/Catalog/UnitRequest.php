<?php

namespace App\Http\Requests\Catalog;

use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UnitRequest extends CatalogRequest
{
    protected function modelClass(): string
    {
        return Unit::class;
    }

    protected function routeKey(): string
    {
        return 'unit';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Unit::class)->ignore($this->catalogModel())],
        ];
    }
}
