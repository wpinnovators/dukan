<?php

namespace App\Actions\Catalog;

use App\Models\Booker;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SaveWithBrands
{
    /**
     * Create or update a booker/supplier and sync the brands they serve.
     *
     * @template T of Booker|Supplier
     *
     * @param  T  $model
     * @param  array<string, mixed>  $data  Validated request data, optionally with brand_ids.
     * @return T
     */
    public function handle(Booker|Supplier $model, array $data): Booker|Supplier
    {
        return DB::transaction(function () use ($model, $data) {
            $model->fill(collect($data)->except('brand_ids')->all())->save();

            if (array_key_exists('brand_ids', $data)) {
                $model->brands()->sync($data['brand_ids']);
            }

            return $model->load('brands');
        });
    }
}
