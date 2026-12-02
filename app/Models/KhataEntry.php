<?php

namespace App\Models;

use App\Enums\KhataEntryType;
use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $khata_account_id
 * @property KhataEntryType $type
 * @property string $amount
 * @property PaymentMethod|null $payment_method
 * @property string|null $note
 * @property CarbonImmutable $entry_date
 * @property int|null $user_id
 */
#[Fillable(['khata_account_id', 'type', 'amount', 'payment_method', 'note', 'entry_date', 'user_id'])]
class KhataEntry extends Model
{
    protected function casts(): array
    {
        return [
            'type' => KhataEntryType::class,
            'payment_method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<KhataAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(KhataAccount::class, 'khata_account_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Effect on the balance: credits increase it, payments reduce it.
     */
    public function signedAmount(): float
    {
        return $this->type === KhataEntryType::Payment ? -(float) $this->amount : (float) $this->amount;
    }
}
