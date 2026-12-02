<?php

namespace App\Actions\Khata;

use App\Enums\KhataEntryType;
use App\Enums\PaymentMethod;
use App\Models\KhataAccount;
use App\Models\KhataEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordKhataEntry
{
    /**
     * Record credit (udhaar), a payment, or an adjustment.
     * Going over the monthly limit is allowed; the caller shows the returned warning.
     *
     * @return array{entry: KhataEntry, balance: float, limit_warning: string|null}
     */
    public function handle(
        KhataAccount $account,
        KhataEntryType $type,
        float $amount,
        User $user,
        ?PaymentMethod $method = null,
        ?string $note = null,
        ?string $entryDate = null,
    ): array {
        return DB::transaction(function () use ($account, $type, $amount, $user, $method, $note, $entryDate) {
            KhataAccount::query()->whereKey($account->id)->lockForUpdate()->first();

            $entry = $account->entries()->create([
                'type' => $type,
                'amount' => $amount,
                'payment_method' => $type === KhataEntryType::Payment ? ($method ?? PaymentMethod::Cash) : null,
                'note' => $note,
                'entry_date' => $entryDate ?? now()->toDateString(),
                'user_id' => $user->id,
            ]);

            $balance = $account->outstandingBalance();
            $limit = (float) $account->monthly_limit;

            return [
                'entry' => $entry,
                'balance' => round($balance, 2),
                'limit_warning' => $type === KhataEntryType::Credit && $limit > 0 && $balance > $limit
                    ? (string) __(':name now owes Rs :balance, over the monthly limit of Rs :limit.', [
                        'name' => $account->full_name,
                        'balance' => number_format($balance),
                        'limit' => number_format($limit),
                    ])
                    : null,
            ];
        });
    }
}
