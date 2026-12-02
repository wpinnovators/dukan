<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Money owed to (bill) or paid to (payment) a brand.
 *
 * @property int $id
 * @property int $brand_id
 * @property LedgerEntryType $type
 * @property string $amount
 * @property PaymentMethod|null $method
 * @property CarbonImmutable $entry_date
 * @property string|null $note
 * @property int|null $user_id
 */
#[Fillable(['brand_id', 'type', 'amount', 'method', 'entry_date', 'note', 'user_id'])]
class BrandLedgerEntry extends Model
{
    protected function casts(): array
    {
        return [
            'type' => LedgerEntryType::class,
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The entry's effect on the amount owed: bills increase it, payments reduce it.
     */
    public function signedAmount(): float
    {
        return $this->type === LedgerEntryType::Payment ? -(float) $this->amount : (float) $this->amount;
    }
}
