<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['email'])]
    #[TestWith(['phone'])]
    public function test_staff_can_get_a_token_with_email_or_phone(string $field): void
    {
        $user = User::factory()->salesman()->create(['email' => 'zia@dukan.test', 'phone' => '03001234567']);

        $response = $this->postJson(route('api.v1.auth.login'), [
            'login' => $user->{$field},
            'password' => 'password',
            'device_name' => 'Pixel 7',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'salesman');
        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id, 'name' => 'Pixel 7']);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->salesman()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'login' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'Pixel 7',
        ])->assertUnprocessable()->assertJsonValidationErrors(['login' => __('auth.failed')]);
    }

    public function test_deactivated_staff_cannot_get_a_token(): void
    {
        $user = User::factory()->salesman()->inactive()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'login' => $user->email,
            'password' => 'password',
            'device_name' => 'Pixel 7',
        ])->assertUnprocessable()->assertJsonValidationErrors(['login' => 'Your account has been deactivated.']);
    }

    public function test_login_requires_credentials_and_a_device_name(): void
    {
        $this->postJson(route('api.v1.auth.login'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password', 'device_name']);
    }

    public function test_me_returns_the_user_with_permissions(): void
    {
        $user = User::factory()->salesman()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.role', 'salesman')
            ->assertJsonFragment(['inventory.open_box'])
            ->assertJsonMissing(['users.manage']);
    }

    public function test_guests_receive_401(): void
    {
        $this->getJson(route('api.v1.auth.me'))->assertUnauthorized();
    }

    public function test_a_deactivated_user_with_an_existing_token_is_refused(): void
    {
        $user = User::factory()->salesman()->inactive()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.auth.me'))
            ->assertForbidden();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->salesman()->create();
        $token = $user->createToken('Pixel 7')->plainTextToken;

        $this->withToken($token)->postJson(route('api.v1.auth.logout'))->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
