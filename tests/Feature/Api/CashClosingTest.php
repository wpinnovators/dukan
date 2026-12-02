<?php

namespace Tests\Feature\Api;

use App\Models\CashClosing;
use App\Models\KhataAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashClosingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 21:00');
    }

    public function test_the_count_is_totalled_by_note_and_sales_exclude_the_opening_float(): void
    {
        CashClosing::factory()->create(['closing_date' => '2026-12-07', 'kept_in_shop' => 3458]);

        // The shop's sheet: 5510 in 10s, 2040 in 20s, 10700 in 50s, 20900 in 100s,
        // 20000 in 500s, 42000 in 1000s, 40000 in 5000s = 141,150.
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), [
                'closing_date' => '2026-12-08',
                'counts' => ['10' => 551, '20' => 102, '50' => 214, '100' => 209, '500' => 40, '1000' => 42, '5000' => 8],
                'coins_amount' => 0,
                'kept_in_shop' => 3000,
            ])
            ->assertCreated()
            ->assertJsonPath('data.counted_total', '141150.00')
            ->assertJsonPath('data.opening_float', '3458.00')
            ->assertJsonPath('data.gross_sales', '137692.00')
            ->assertJsonPath('data.taken_home', '138150.00')
            ->assertJsonPath('data.counts.5000', 8);
    }

    public function test_khata_payments_received_in_cash_are_not_counted_as_sales(): void
    {
        $account = KhataAccount::factory()->create();
        $account->entries()->create(['type' => 'payment', 'amount' => 2000, 'payment_method' => 'cash', 'entry_date' => '2026-12-08']);
        $account->entries()->create(['type' => 'payment', 'amount' => 999, 'payment_method' => 'bank', 'entry_date' => '2026-12-08']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), [
                'closing_date' => '2026-12-08',
                'counts' => ['1000' => 30],
            ])
            ->assertCreated()
            ->assertJsonPath('data.khata_cash_received', '2000.00')
            ->assertJsonPath('data.gross_sales', '28000.00');
    }

    public function test_resubmitting_the_same_day_corrects_it_instead_of_duplicating(): void
    {
        $user = User::factory()->salesman()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-08', 'counts' => ['1000' => 20]])
            ->assertCreated();

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-08', 'counts' => ['1000' => 25]])
            ->assertOk()
            ->assertJsonPath('data.counted_total', '25000.00');

        $this->assertDatabaseCount('cash_closings', 1);
    }

    public function test_changing_a_days_kept_cash_updates_the_next_days_sales(): void
    {
        $user = User::factory()->salesman()->create();
        CashClosing::factory()->create(['closing_date' => '2026-12-08', 'counted_total' => 30000, 'opening_float' => 1000, 'gross_sales' => 29000, 'khata_cash_received' => 0]);

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-07', 'counts' => ['1000' => 10], 'kept_in_shop' => 4000])
            ->assertCreated();

        $next = CashClosing::query()->whereDate('closing_date', '2026-12-08')->firstOrFail();
        $this->assertSame('4000.00', $next->opening_float);
        $this->assertSame('26000.00', $next->gross_sales);
    }

    public function test_you_cannot_keep_more_cash_than_was_counted(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-08', 'counts' => ['100' => 5], 'kept_in_shop' => 600])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kept_in_shop' => 'You cannot keep more than the Rs 500 counted.']);
    }

    public function test_only_configured_notes_can_be_counted(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-08', 'counts' => ['75' => 2]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['counts' => 'Count only these notes: 5000, 1000, 500, 100, 50, 20, 10.']);
    }

    public function test_future_days_cannot_be_closed(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-09', 'counts' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['closing_date']);
    }

    public function test_salesmen_cannot_change_a_finalized_day_but_administrators_can(): void
    {
        CashClosing::factory()->finalized()->create(['closing_date' => '2026-12-08']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-08', 'counts' => ['1000' => 1]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['closing_date' => 'This day is already finalized. Ask an administrator to change it.']);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.store'), ['closing_date' => '2026-12-08', 'counts' => ['1000' => 1]])
            ->assertOk();
    }

    public function test_only_administrators_finalize(): void
    {
        $closing = CashClosing::factory()->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.cash.finalize', $closing))
            ->assertForbidden();

        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin, 'sanctum')
            ->postJson(route('api.v1.cash.finalize', $closing))
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized')
            ->assertJsonPath('data.finalized_by.id', $admin->id);
    }

    public function test_preview_gives_the_notes_float_and_khata_cash_for_the_day(): void
    {
        CashClosing::factory()->create(['closing_date' => '2026-12-07', 'kept_in_shop' => 1500]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.cash.preview', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertJsonPath('denominations', [5000, 1000, 500, 100, 50, 20, 10])
            ->assertJsonPath('opening_float', 1500)
            ->assertJsonPath('existing', null);
    }

    public function test_the_sales_report_totals_sales_and_savings(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin, 'sanctum')->putJson(route('api.v1.settings.update'), ['opening_savings' => 80000])->assertOk();

        CashClosing::factory()->create(['closing_date' => '2026-12-01', 'gross_sales' => 20000, 'taken_home' => 18000]);
        CashClosing::factory()->create(['closing_date' => '2026-12-02', 'gross_sales' => 30000, 'taken_home' => 28000]);
        CashClosing::factory()->create(['closing_date' => '2026-11-30', 'gross_sales' => 99999, 'taken_home' => 10000]);

        $this->actingAs($admin, 'sanctum')
            ->getJson(route('api.v1.reports.sales', ['from' => '2026-12-01', 'to' => '2026-12-08']))
            ->assertOk()
            ->assertJsonPath('days', 2)
            ->assertJsonPath('total_sales', 50000)
            ->assertJsonPath('average_daily_sales', 25000)
            ->assertJsonPath('total_taken_home', 46000)
            ->assertJsonPath('savings_to_date', 136000);
    }

    public function test_salesmen_cannot_see_the_sales_report_or_change_settings(): void
    {
        $salesman = User::factory()->salesman()->create();

        $this->actingAs($salesman, 'sanctum')->getJson(route('api.v1.reports.sales'))->assertForbidden();
        $this->actingAs($salesman, 'sanctum')->putJson(route('api.v1.settings.update'), ['opening_savings' => 1])->assertForbidden();
    }

    public function test_administrators_can_change_the_notes_to_count(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->putJson(route('api.v1.settings.update'), ['cash_denominations' => [10, 5000, 1000, 500, 100, 50, 20, 75]])
            ->assertOk()
            ->assertJsonPath('data.cash_denominations', [5000, 1000, 500, 100, 75, 50, 20, 10]);
    }
}
