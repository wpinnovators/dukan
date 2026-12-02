<?php

namespace App\Actions\Khata;

use App\Models\KhataAccount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Customers who owe money and either pay within the next few days or have missed their payment date.
 */
class KhataDueList
{
    /**
     * @return array{due_soon: Collection<int, KhataAccount>, overdue: Collection<int, KhataAccount>}
     */
    public function handle(CarbonInterface $today, int $withinDays = 7): array
    {
        $owing = KhataAccount::query()
            ->withBalance()
            ->where('is_active', true)
            ->orderBy('first_name')
            ->get()
            ->filter(fn (KhataAccount $account) => (float) $account->balance > 0);

        $overdue = $owing->filter(fn (KhataAccount $account) => $account->isOverdue($today));

        $dueSoon = $owing
            ->reject(fn (KhataAccount $account) => $account->isOverdue($today))
            ->filter(fn (KhataAccount $account) => $account->nextDueDate($today)->diffInDays($today->copy()->startOfDay(), true) <= $withinDays)
            ->sortBy(fn (KhataAccount $account) => $account->nextDueDate($today)->timestamp);

        return [
            'due_soon' => new Collection($dueSoon->values()->all()),
            'overdue' => new Collection($overdue->values()->all()),
        ];
    }
}
