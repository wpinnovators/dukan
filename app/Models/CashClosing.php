<?php

namespace App\Models;

use App\Enums\CashClosingStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CashClosingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * End-of-day cash count.
 *
 * gross_sales = counted_total − opening_float − khata_cash_received
 * taken_home  = counted_total − kept_in_shop
 *
 * @property int $id
 * @property CarbonImmutable $closing_date
 * @property string $opening_float
 * @property string $coins_amount
 * @property string $counted_total
 * @property string $khata_cash_received
 * @property string $gross_sales
 * @property string $kept_in_shop
 * @property string $taken_home
 * @property string|null $note
 * @property CashClosingStatus $status
 * @property int|null $submitted_by
 * @property int|null $finalized_by
 * @property CarbonImmutable|null $finalized_at
 */
#[Fillable([
    'closing_date', 'opening_float', 'coins_amount', 'counted_total', 'khata_cash_received',
    'gross_sales', 'kept_in_shop', 'taken_home', 'note', 'status', 'submitted_by',
])]
class CashClosing extends Model
{
    /** @use HasFactory<CashClosingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'opening_float' => 'decimal:2',
            'coins_amount' => 'decimal:2',
            'counted_total' => 'decimal:2',
            'khata_cash_received' => 'decimal:2',
            'gross_sales' => 'decimal:2',
            'kept_in_shop' => 'decimal:2',
            'taken_home' => 'decimal:2',
            'status' => CashClosingStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<CashClosingDenomination, $this>
     */
    public function denominations(): HasMany
    {
        return $this->hasMany(CashClosingDenomination::class)->orderByDesc('denomination');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isFinalized(): bool
    {
        return $this->status === CashClosingStatus::Finalized;
    }
}
