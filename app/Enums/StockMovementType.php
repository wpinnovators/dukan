<?php

namespace App\Enums;

enum StockMovementType: string
{
    /** Stock counted when the system is first set up. */
    case Opening = 'opening';

    /** Stock received from a supplier delivery. */
    case Purchase = 'purchase';

    /** A box/carton opened for loose sale at the counter. */
    case BoxOpened = 'box_opened';

    /** Items taken home from the shop. */
    case HomeExpense = 'home_expense';

    /** Manual correction after a stock count (damage, expiry, miscount). */
    case Adjustment = 'adjustment';

    /** Stock returned to the supplier. */
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening stock',
            self::Purchase => 'Purchase',
            self::BoxOpened => 'Box opened',
            self::HomeExpense => 'Home expense',
            self::Adjustment => 'Adjustment',
            self::Return => 'Returned to supplier',
        };
    }
}
