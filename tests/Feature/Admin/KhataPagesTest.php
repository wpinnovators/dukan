<?php

namespace Tests\Feature\Admin;

use App\Models\KhataAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KhataPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_khata_list_shows_balances_and_due_lists(): void
    {
        $account = KhataAccount::factory()->create(['first_name' => 'Bilal', 'last_name' => null]);
        $account->entries()->create(['type' => 'credit', 'amount' => 700, 'entry_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.khata.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/khata/index')
                ->where('accounts.data.0.full_name', 'Bilal')
                ->where('accounts.data.0.balance', 700)
                ->has('dueSoon')
                ->has('overdue'));
    }

    public function test_over_limit_credit_from_the_panel_flashes_a_warning(): void
    {
        $account = KhataAccount::factory()->create(['monthly_limit' => 100]);

        $this->actingAs(User::factory()->salesman()->create())
            ->from(route('admin.khata.show', $account))
            ->post(route('admin.khata.entries.store', $account), ['type' => 'credit', 'amount' => 500])
            ->assertRedirect(route('admin.khata.show', $account))
            ->assertInertiaFlash('toast.type', 'warning');

        $this->assertSame(500.0, $account->outstandingBalance());
    }

    public function test_the_account_page_shows_the_ledger(): void
    {
        $account = KhataAccount::factory()->create();
        $account->entries()->create(['type' => 'credit', 'amount' => 300, 'entry_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.khata.show', $account))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/khata/show')
                ->where('account.balance', 300)
                ->has('entries.data', 1));
    }
}
