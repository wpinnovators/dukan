<?php

namespace App\Enums;

enum HomeExpenseType: string
{
    /** Shop items taken home (valued at sale price). */
    case Items = 'items';

    /** Cash withdrawn for things the shop does not stock. */
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Items => 'Items',
            self::Cash => 'Cash',
        };
    }
}
