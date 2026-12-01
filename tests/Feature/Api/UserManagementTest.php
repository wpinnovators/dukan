<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_can_list_users(): void
    {
        $admin = User::factory()->administrator()->create(['name' => 'Ejaz']);
        User::factory()->salesman()->create(['name' => 'Siraj']);

        $this->actingAs($admin, 'sanctum')
            ->getJson(route('api.v1.users.index', ['role' => 'salesman']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Siraj');
    }

    public function test_salesmen_cannot_manage_users(): void
    {
        $salesman = User::factory()->salesman()->create();

        $this->actingAs($salesman, 'sanctum')
            ->getJson(route('api.v1.users.index'))
            ->assertForbidden();
    }

    public function test_administrators_can_create_a_salesman_with_only_a_phone(): void
    {
        $admin = User::factory()->administrator()->create();

        $response = $this->actingAs($admin, 'sanctum')->postJson(route('api.v1.users.store'), [
            'name' => 'Ahsan ul Haq',
            'phone' => '03111234567',
            'password' => 'secret-pass',
            'role' => 'salesman',
        ]);

        $response->assertCreated()->assertJsonPath('data.role', 'salesman');
        $user = User::where('phone', '03111234567')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertTrue($user->hasRole('salesman'));
        $this->assertTrue(Hash::check('secret-pass', $user->password));
    }

    public function test_creating_a_user_requires_an_email_or_phone_and_a_valid_role(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin, 'sanctum')->postJson(route('api.v1.users.store'), [
            'name' => 'Nobody',
            'password' => 'secret-pass',
            'role' => 'booker',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone', 'role']);
    }

    public function test_deactivating_a_user_revokes_their_tokens(): void
    {
        $admin = User::factory()->administrator()->create();
        $salesman = User::factory()->salesman()->create();
        $salesman->createToken('Pixel 7');

        $this->actingAs($admin, 'sanctum')
            ->patchJson(route('api.v1.users.update', $salesman), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $salesman->tokens()->count());
    }

    public function test_administrators_can_change_a_users_role(): void
    {
        $admin = User::factory()->administrator()->create();
        $salesman = User::factory()->salesman()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson(route('api.v1.users.update', $salesman), ['role' => 'administrator'])
            ->assertOk();

        $this->assertTrue($salesman->fresh()->hasRole('administrator'));
        $this->assertFalse($salesman->fresh()->hasRole('salesman'));
    }

    public function test_administrators_cannot_lock_themselves_out(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson(route('api.v1.users.update', $admin), ['is_active' => false, 'role' => 'salesman'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'is_active' => 'You cannot deactivate your own account.',
                'role' => 'You cannot remove your own administrator role.',
            ]);
    }

    public function test_administrators_can_delete_another_user_but_not_themselves(): void
    {
        $admin = User::factory()->administrator()->create();
        $salesman = User::factory()->salesman()->create();

        $this->actingAs($admin, 'sanctum')->deleteJson(route('api.v1.users.destroy', $salesman))->assertNoContent();
        $this->assertModelMissing($salesman);

        $this->actingAs($admin, 'sanctum')->deleteJson(route('api.v1.users.destroy', $admin))->assertForbidden();
    }
}
