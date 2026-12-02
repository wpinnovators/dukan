<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Ordered = 'ordered';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Ordered => 'Ordered',
            self::PartiallyReceived => 'Partially received',
            self::Received => 'Received',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Orders still waiting for (some) stock.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Ordered, self::PartiallyReceived];
    }
}
