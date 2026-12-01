<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_see_the_user_list(): void
    {
        $admin = User::factory()->administrator()->create();
        User::factory()->salesman()->create(['name' => 'Siraj ul Haq']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Siraj']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/index')
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Siraj ul Haq')
                ->where('filters.search', 'Siraj'));
    }

    public function test_salesmen_cannot_open_user_management(): void
    {
        $salesman = User::factory()->salesman()->create();

        $this->actingAs($salesman)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_administrators_can_add_a_user_from_the_panel(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Zia ul Haq',
                'phone' => '03211234567',
                'email' => '',
                'password' => 'secret-pass',
                'role' => 'salesman',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue(User::where('phone', '03211234567')->firstOrFail()->hasRole('salesman'));
    }

    public function test_leaving_the_password_blank_keeps_the_current_one(): void
    {
        $admin = User::factory()->administrator()->create();
        $salesman = User::factory()->salesman()->create();
        $originalHash = $salesman->password;

        $this->actingAs($admin)
            ->put(route('admin.users.update', $salesman), [
                'name' => 'Renamed',
                'phone' => $salesman->phone,
                'email' => $salesman->email,
                'password' => '',
                'role' => 'salesman',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.users.index'));

        $salesman->refresh();
        $this->assertSame('Renamed', $salesman->name);
        $this->assertSame($originalHash, $salesman->password);
        $this->assertFalse($salesman->is_active);
    }
}
