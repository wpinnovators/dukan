<?php

namespace App\Enums;

enum CashClosingStatus: string
{
    /** Counted and submitted; can still be corrected. */
    case Submitted = 'submitted';

    /** Checked by an administrator and locked. */
    case Finalized = 'finalized';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::Finalized => 'Finalized',
        };
    }
}
