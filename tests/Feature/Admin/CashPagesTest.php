<?php

namespace Tests\Feature\Admin;

use App\Models\CashClosing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CashPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_salesmen_see_the_month_without_financial_totals(): void
    {
        CashClosing::factory()->create(['closing_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.cash.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/cash/index')
                ->has('closings', 1)
                ->where('summary', null));
    }

    public function test_administrators_see_monthly_totals(): void
    {
        CashClosing::factory()->create(['closing_date' => now()->toDateString(), 'gross_sales' => 12345]);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.cash.index'))
            ->assertInertia(fn (Assert $page) => $page->where('summary.total_sales', 12345));
    }

    public function test_the_count_form_is_prefilled_for_an_already_counted_day(): void
    {
        $closing = CashClosing::factory()->create(['closing_date' => now()->toDateString()]);
        $closing->denominations()->create(['denomination' => 1000, 'count' => 7]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.cash.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/cash/form')
                ->where('existing.counts.1000', 7)
                ->where('denominations.0', 5000));
    }

    public function test_saving_from_the_panel_redirects_to_that_month(): void
    {
        $this->actingAs(User::factory()->salesman()->create())
            ->post(route('admin.cash.store'), [
                'closing_date' => now()->toDateString(),
                'counts' => ['1000' => 5],
            ])
            ->assertRedirect(route('admin.cash.index', ['month' => now()->format('Y-m')]));
    }

    public function test_only_administrators_open_shop_settings(): void
    {
        $this->actingAs(User::factory()->salesman()->create())->get(route('admin.shop-settings.edit'))->assertForbidden();

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.shop-settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('settings.monthly_home_allowance', 100000));
    }
}
