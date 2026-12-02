<?php

namespace App\Models;

use App\Enums\KhataEntryType;
use App\Models\Concerns\HasImages;
use App\Models\Concerns\Searchable;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\KhataAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A post-paid (khata) customer who settles their balance monthly on a fixed day.
 *
 * @property int $id
 * @property string $first_name
 * @property string|null $last_name
 * @property string $phone
 * @property string|null $address
 * @property string $monthly_limit 0 means no limit
 * @property int $payment_day
 * @property string|null $notes
 * @property bool $is_active
 * @property-read string $full_name
 * @property-read string|null $balance Only when selected via withBalance()
 * @property-read string|null $last_payment_date Only when selected via withBalance()
 */
#[Fillable(['first_name', 'last_name', 'phone', 'address', 'monthly_limit', 'payment_day', 'notes', 'is_active'])]
class KhataAccount extends Model
{
    /** @use HasFactory<KhataAccountFactory> */
    use HasFactory, HasImages, Searchable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'monthly_limit' => 0,
        'is_active' => true,
    ];

    protected function searchableColumns(): array
    {
        return ['first_name', 'last_name', 'phone'];
    }

    /**
     * @return array<string, array{column: string, disk: string}>
     */
    public function imageFields(): array
    {
        return [
            'avatar' => ['column' => 'avatar_path', 'disk' => 'public'],
            'cnic_front' => ['column' => 'cnic_front_path', 'disk' => 'local'],
            'cnic_back' => ['column' => 'cnic_back_path', 'disk' => 'local'],
        ];
    }

    protected function casts(): array
    {
        return [
            'monthly_limit' => 'decimal:2',
            'payment_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<KhataEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(KhataEntry::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * Add `balance` (credits + adjustments − payments) and `last_payment_date` columns.
     *
     * @param  Builder<KhataAccount>  $query
     */
    public function scopeWithBalance(Builder $query): void
    {
        $query->addSelect([
            'balance' => KhataEntry::query()
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'payment' THEN -amount ELSE amount END), 0)")
                ->whereColumn('khata_account_id', 'khata_accounts.id'),
            'last_payment_date' => KhataEntry::query()
                ->selectRaw('MAX(entry_date)')
                ->whereColumn('khata_account_id', 'khata_accounts.id')
                ->where('type', KhataEntryType::Payment),
        ]);
    }

    /**
     * The amount the customer currently owes.
     */
    public function outstandingBalance(): float
    {
        return (float) $this->entries()
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'payment' THEN -amount ELSE amount END), 0) as balance")
            ->value('balance');
    }

    /**
     * The payment date in the given month, clamped to the month's last day (e.g. 31 → 28 Feb).
     */
    public function dueDateInMonth(CarbonInterface $month): CarbonImmutable
    {
        $month = CarbonImmutable::instance($month)->startOfMonth();

        return $month->setDay(min($this->payment_day, $month->daysInMonth));
    }

    /**
     * The next payment date on or after $from.
     */
    public function nextDueDate(CarbonInterface $from): CarbonImmutable
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $thisMonth = $this->dueDateInMonth($from);

        return $thisMonth->greaterThanOrEqualTo($from) ? $thisMonth : $this->dueDateInMonth($from->addMonthNoOverflow());
    }

    /**
     * The most recent payment date before $from (the one the customer should already have paid on).
     */
    public function previousDueDate(CarbonInterface $from): CarbonImmutable
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $thisMonth = $this->dueDateInMonth($from);

        return $thisMonth->lessThan($from) ? $thisMonth : $this->dueDateInMonth($from->subMonthNoOverflow());
    }

    /**
     * Owes money and has not paid since the last payment date passed.
     * Requires withBalance() (balance and last_payment_date).
     */
    public function isOverdue(CarbonInterface $today): bool
    {
        if ((float) $this->balance <= 0) {
            return false;
        }

        $previousDue = $this->previousDueDate($today);

        return $this->last_payment_date === null
            ? $this->created_at !== null && $this->created_at->lessThan($previousDue)
            : CarbonImmutable::parse($this->last_payment_date)->lessThan($previousDue);
    }
}
