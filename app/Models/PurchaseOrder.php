<?php

namespace App\Models;

use App\Enums\PurchaseOrderStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An order placed with a booker during their visit.
 *
 * @property int $id
 * @property int $booker_id
 * @property PurchaseOrderStatus $status
 * @property CarbonImmutable $order_date
 * @property CarbonImmutable|null $expected_date
 * @property string|null $note
 * @property int|null $created_by
 */
#[Fillable(['booker_id', 'status', 'order_date', 'expected_date', 'note', 'created_by'])]
class PurchaseOrder extends Model
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'ordered',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseOrderStatus::class,
            'order_date' => 'date',
            'expected_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Booker, $this>
     */
    public function booker(): BelongsTo
    {
        return $this->belongsTo(Booker::class);
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, PurchaseOrderStatus::open(), true);
    }

    /**
     * Recalculate the status from received quantities.
     */
    public function refreshStatus(): void
    {
        if ($this->status === PurchaseOrderStatus::Cancelled) {
            return;
        }

        $items = $this->items()->get();
        $received = $items->sum('received_units');

        $this->status = match (true) {
            $received === 0 => PurchaseOrderStatus::Ordered,
            $items->every(fn (PurchaseOrderItem $item) => $item->received_units >= $item->quantity_units) => PurchaseOrderStatus::Received,
            default => PurchaseOrderStatus::PartiallyReceived,
        };

        $this->save();
    }
}
