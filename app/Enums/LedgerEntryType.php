<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    /** Money owed to the brand for a delivery. */
    case Bill = 'bill';

    /** Money paid to the brand. */
    case Payment = 'payment';

    /** Manual correction (signed). */
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Bill => 'Bill',
            self::Payment => 'Payment',
            self::Adjustment => 'Adjustment',
        };
    }
}
