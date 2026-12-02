<?php

namespace App\Actions\Purchasing;

use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Models\Brand;
use App\Models\BrandLedgerEntry;
use App\Models\User;

/**
 * Record a payment to a brand, or a manual adjustment to what is owed.
 */
class RecordBrandLedgerEntry
{
    public function handle(
        Brand $brand,
        LedgerEntryType $type,
        float $amount,
        User $user,
        ?PaymentMethod $method = null,
        ?string $entryDate = null,
        ?string $note = null,
    ): BrandLedgerEntry {
        return $brand->ledgerEntries()->create([
            'type' => $type,
            'amount' => $amount,
            'method' => $type === LedgerEntryType::Payment ? ($method ?? PaymentMethod::Cash) : null,
            'entry_date' => $entryDate ?? now()->toDateString(),
            'note' => $note,
            'user_id' => $user->id,
        ]);
    }
}
