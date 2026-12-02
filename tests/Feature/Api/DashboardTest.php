<?php

namespace Tests\Feature\Api;

use App\Actions\Inventory\OpenBox;
use App\Models\Booker;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_counts_boxes_opened_and_lists_todays_bookers(): void
    {
        $this->travelTo('2026-12-07 10:00'); // Monday
        $salesman = User::factory()->salesman()->create();
        $product = Product::factory()->withStock(100)->create(['pieces_per_unit' => 10]);
        app(OpenBox::class)->handle($product, $salesman, 2);
        app(OpenBox::class)->handle($product, $salesman);
        Booker::factory()->visitsOn([1])->create(['name' => 'Aslam']);
        Booker::factory()->visitsOn([2])->create(['name' => 'Tuesday']);

        $this->actingAs($salesman, 'sanctum')
            ->getJson(route('api.v1.dashboard'))
            ->assertOk()
            ->assertJsonPath('data.weekday', 'Monday')
            ->assertJsonPath('data.boxes_opened_today', 3)
            ->assertJsonCount(1, 'data.bookers_today')
            ->assertJsonPath('data.bookers_today.0.name', 'Aslam');
    }

    public function test_financial_figures_are_hidden_from_salesmen(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.dashboard'))
            ->assertJsonPath('data.sales', null)
            ->assertJsonPath('data.home_allowance', null);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->getJson(route('api.v1.dashboard'))
            ->assertJsonPath('data.sales.month_to_date', 0)
            ->assertJsonPath('data.home_allowance.allowance', 100000);
    }
}
