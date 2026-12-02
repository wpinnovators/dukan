<?php

namespace App\Actions\Cash;

use App\Enums\CashClosingStatus;
use App\Models\CashClosing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Save (or correct) a day's cash count. Re-submitting the same date updates it until it is finalized.
 */
class SubmitCashClosing
{
    public function __construct(private CashClosingCalculator $calculator) {}

    /**
     * @param  array<int, int>  $counts  denomination => number of notes
     */
    public function handle(
        string $date,
        array $counts,
        float $coins,
        float $keptInShop,
        User $user,
        ?string $note = null,
        bool $allowFinalizedEdit = false,
    ): CashClosing {
        $day = CarbonImmutable::parse($date)->startOfDay();

        return DB::transaction(function () use ($day, $counts, $coins, $keptInShop, $user, $note, $allowFinalizedEdit) {
            $closing = CashClosing::query()->whereDate('closing_date', $day->toDateString())->lockForUpdate()->first()
                ?? new CashClosing(['closing_date' => $day->toDateString()]);

            if ($closing->exists && $closing->isFinalized() && ! $allowFinalizedEdit) {
                throw ValidationException::withMessages([
                    'closing_date' => __('This day is already finalized. Ask an administrator to change it.'),
                ]);
            }

            $figures = $this->calculator->figures($day, $counts, $coins);

            if ($keptInShop > $figures['counted_total']) {
                throw ValidationException::withMessages([
                    'kept_in_shop' => __('You cannot keep more than the Rs :total counted.', ['total' => number_format($figures['counted_total'])]),
                ]);
            }

            $closing->fill([
                ...$figures,
                'coins_amount' => $coins,
                'kept_in_shop' => $keptInShop,
                'taken_home' => round($figures['counted_total'] - $keptInShop, 2),
                'note' => $note,
                'status' => $closing->status ?? CashClosingStatus::Submitted,
                'submitted_by' => $user->id,
            ])->save();

            $closing->denominations()->delete();

            foreach ($counts as $denomination => $count) {
                if ($count > 0) {
                    $closing->denominations()->create(['denomination' => $denomination, 'count' => $count]);
                }
            }

            $this->refreshNextDay($closing);

            return $closing->load('denominations', 'submitter', 'finalizer');
        });
    }

    /**
     * The next day's opening float depends on today's kept_in_shop, so refresh it (unless finalized).
     */
    private function refreshNextDay(CashClosing $closing): void
    {
        $next = CashClosing::query()
            ->whereDate('closing_date', '>', $closing->closing_date->toDateString())
            ->orderBy('closing_date')
            ->first();

        if ($next === null || $next->isFinalized()) {
            return;
        }

        $openingFloat = (float) $closing->kept_in_shop;

        $next->update([
            'opening_float' => $openingFloat,
            'gross_sales' => round((float) $next->counted_total - $openingFloat - (float) $next->khata_cash_received, 2),
        ]);
    }
}
