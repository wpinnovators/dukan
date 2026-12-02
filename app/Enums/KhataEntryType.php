<?php

namespace App\Enums;

enum KhataEntryType: string
{
    /** Goods taken on credit. */
    case Credit = 'credit';

    /** Money paid back by the customer. */
    case Payment = 'payment';

    /** Manual correction by an administrator (signed). */
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Credit (udhaar)',
            self::Payment => 'Payment',
            self::Adjustment => 'Adjustment',
        };
    }
}
