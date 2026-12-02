<?php

namespace Tests\Feature\Api;

use App\Models\KhataAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KhataTest extends TestCase
{
    use RefreshDatabase;

    public function test_salesmen_can_open_a_khata_account(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.khata-accounts.store'), [
                'first_name' => 'Bilal',
                'last_name' => 'Khan',
                'phone' => '03001234567',
                'address' => 'Street 4, Mohalla Jinnah',
                'monthly_limit' => 15000,
                'payment_day' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.full_name', 'Bilal Khan')
            ->assertJsonPath('data.balance', 0);
    }

    public function test_khata_phone_numbers_are_unique_and_payment_day_is_a_day_of_month(): void
    {
        KhataAccount::factory()->create(['phone' => '03001234567']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.khata-accounts.store'), [
                'first_name' => 'Bilal',
                'phone' => '03001234567',
                'monthly_limit' => 0,
                'payment_day' => 32,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'phone' => 'A khata account with this phone number already exists.',
                'payment_day',
            ]);
    }

    public function test_credit_increases_and_payments_reduce_the_balance(): void
    {
        $user = User::factory()->salesman()->create();
        $account = KhataAccount::factory()->create(['monthly_limit' => 10000]);

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'credit', 'amount' => 1250, 'note' => 'Oil, sugar'])
            ->assertCreated()
            ->assertJsonPath('balance', 1250)
            ->assertJsonPath('limit_warning', null);

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'payment', 'amount' => 1000])
            ->assertCreated()
            ->assertJsonPath('data.payment_method', 'cash')
            ->assertJsonPath('balance', 250);
    }

    public function test_credit_over_the_monthly_limit_is_saved_with_a_warning(): void
    {
        $account = KhataAccount::factory()->create(['first_name' => 'Bilal', 'last_name' => 'Khan', 'monthly_limit' => 5000]);
        $account->entries()->create(['type' => 'credit', 'amount' => 4500, 'entry_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'credit', 'amount' => 1000])
            ->assertCreated()
            ->assertJsonPath('balance', 5500)
            ->assertJsonPath('limit_warning', 'Bilal Khan now owes Rs 5,500, over the monthly limit of Rs 5,000.');
    }

    public function test_a_zero_limit_means_no_limit(): void
    {
        $account = KhataAccount::factory()->create(['monthly_limit' => 0]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'credit', 'amount' => 99999])
            ->assertJsonPath('limit_warning', null);
    }

    public function test_amounts_must_be_positive_for_credit_and_payment(): void
    {
        $account = KhataAccount::factory()->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'payment', 'amount' => -50])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_only_administrators_can_make_adjustments(): void
    {
        $account = KhataAccount::factory()->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'adjustment', 'amount' => -100, 'note' => 'Discount'])
            ->assertForbidden();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.khata.entries.store', $account), ['type' => 'adjustment', 'amount' => -100, 'note' => 'Discount'])
            ->assertCreated()
            ->assertJsonPath('balance', -100);
    }

    public function test_the_due_list_separates_upcoming_and_overdue_customers(): void
    {
        $this->travelTo('2026-12-08 10:00');

        $dueSoon = KhataAccount::factory()->create(['first_name' => 'Soon', 'payment_day' => 12, 'created_at' => '2026-11-01']);
        $dueSoon->entries()->create(['type' => 'credit', 'amount' => 500, 'entry_date' => '2026-12-01']);
        $dueSoon->entries()->create(['type' => 'payment', 'amount' => 100, 'entry_date' => '2026-11-12']);

        $overdue = KhataAccount::factory()->create(['first_name' => 'Late', 'payment_day' => 5, 'created_at' => '2026-10-01']);
        $overdue->entries()->create(['type' => 'credit', 'amount' => 800, 'entry_date' => '2026-11-20']);
        $overdue->entries()->create(['type' => 'payment', 'amount' => 100, 'entry_date' => '2026-11-05']);

        $settled = KhataAccount::factory()->create(['first_name' => 'Settled', 'payment_day' => 10]);
        $settled->entries()->create(['type' => 'credit', 'amount' => 300, 'entry_date' => '2026-12-01']);
        $settled->entries()->create(['type' => 'payment', 'amount' => 300, 'entry_date' => '2026-12-02']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.khata.due'))
            ->assertOk()
            ->assertJsonCount(1, 'due_soon')
            ->assertJsonPath('due_soon.0.first_name', 'Soon')
            ->assertJsonPath('due_soon.0.next_due_date', '2026-12-12')
            ->assertJsonCount(1, 'overdue')
            ->assertJsonPath('overdue.0.first_name', 'Late')
            ->assertJsonPath('overdue.0.is_overdue', true);
    }

    public function test_an_account_with_entries_cannot_be_deleted(): void
    {
        $account = KhataAccount::factory()->create();
        $account->entries()->create(['type' => 'credit', 'amount' => 10, 'entry_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->deleteJson(route('api.v1.khata-accounts.destroy', $account))
            ->assertConflict();
    }
}
