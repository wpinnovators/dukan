<?php

namespace Tests\Unit;

use App\Models\Booker;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class BookerVisitTest extends TestCase
{
    /**
     * 2026-12-07 is a Monday.
     *
     * @param  list<int>  $visitDays
     */
    #[TestWith([[1], 7], 'weekly on the same weekday')]
    #[TestWith([[1, 4], 3], 'Monday to Thursday')]
    #[TestWith([[0], 6], 'Monday to Sunday')]
    #[TestWith([[2], 1], 'next day')]
    #[TestWith([[], 7], 'no visit days falls back to a week')]
    public function test_days_until_next_visit(array $visitDays, int $expected): void
    {
        $booker = new Booker(['visit_days' => $visitDays]);

        $this->assertSame($expected, $booker->daysUntilNextVisit(CarbonImmutable::parse('2026-12-07')));
    }
}
