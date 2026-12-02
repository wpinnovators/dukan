<?php

namespace App\Models;

use App\Enums\HomeExpenseType;
use Carbon\CarbonImmutable;
use Database\Factories\HomeExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something taken from the shop for home use (items or cash), counted against the monthly allowance.
 *
 * @property int $id
 * @property HomeExpenseType $type
 * @property string $requested_by
 * @property CarbonImmutable $expense_date
 * @property string $total
 * @property string|null $note
 * @property int|null $recorded_by
 */
#[Fillable(['type', 'requested_by', 'expense_date', 'total', 'note', 'recorded_by'])]
class HomeExpense extends Model
{
    /** @use HasFactory<HomeExpenseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => HomeExpenseType::class,
            'expense_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<HomeExpenseItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(HomeExpenseItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
