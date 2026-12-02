<?php

/*
|--------------------------------------------------------------------------
| Shop defaults
|--------------------------------------------------------------------------
|
| Defaults for business settings. Administrators can override these from
| the Settings page; overrides are stored in the `settings` table.
|
*/

return [

    // Pakistani rupee notes counted at the end of the day (largest first).
    'cash_denominations' => [5000, 1000, 500, 100, 50, 20, 10],

    // Savings already at home before the system started (added to the savings total).
    'opening_savings' => 0,

    // Monthly amount the family may take from the shop (items at sale price + cash).
    'monthly_home_allowance' => 100000,

];
