<?php

namespace Tests\Unit;

use App\Models\KhataAccount;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class KhataDueDateTest extends TestCase
{
    #[TestWith([10, '2026-12-08', '2026-12-10'], 'later this month')]
    #[TestWith([10, '2026-12-10', '2026-12-10'], 'due today')]
    #[TestWith([5, '2026-12-08', '2027-01-05'], 'already passed, next month')]
    #[TestWith([31, '2027-02-10', '2027-02-28'], 'clamped to the end of February')]
    #[TestWith([31, '2027-03-01', '2027-03-31'], 'months with 31 days')]
    public function test_next_due_date(int $paymentDay, string $today, string $expected): void
    {
        $account = new KhataAccount(['payment_day' => $paymentDay]);

        $this->assertSame($expected, $account->nextDueDate(CarbonImmutable::parse($today))->toDateString());
    }

    #[TestWith([5, '2026-12-08', '2026-12-05'])]
    #[TestWith([10, '2026-12-10', '2026-11-10'], 'today is not yet "previous"')]
    #[TestWith([31, '2027-03-05', '2027-02-28'])]
    public function test_previous_due_date(int $paymentDay, string $today, string $expected): void
    {
        $account = new KhataAccount(['payment_day' => $paymentDay]);

        $this->assertSame($expected, $account->previousDueDate(CarbonImmutable::parse($today))->toDateString());
    }
}
