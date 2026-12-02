<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $cash_closing_id
 * @property int $denomination
 * @property int $count
 */
#[Fillable(['denomination', 'count'])]
class CashClosingDenomination extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'denomination' => 'integer',
            'count' => 'integer',
        ];
    }
}
