<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_versioned_health_endpoint_is_available(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_a_user_can_register_and_receive_a_sanctum_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Ayesha Khan',
            'email' => 'ayesha@example.test',
            'phone' => '+923001234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'city' => 'Lahore',
            'area' => 'Gulberg',
        ]);

        $response->assertCreated()
            ->assertJsonPath('tokenType', 'Bearer')
            ->assertJsonPath('user.name', 'Ayesha Khan')
            ->assertJsonPath('user.totalReviews', 0)
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('users', [
            'email' => 'ayesha@example.test',
            'phone' => '+923001234567',
            'city' => 'Lahore',
        ]);
    }

    public function test_a_user_can_log_in_by_email_or_phone_and_read_their_profile(): void
    {
        $user = User::query()->create([
            'name' => 'Ayesha Khan',
            'email' => 'ayesha@example.test',
            'phone' => '+923001234567',
            'password' => 'password123',
        ]);

        $login = $this->postJson('/api/v1/login', [
            'emailOrPhone' => $user->phone,
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonPath('user.id', (string) $user->id);

        $this->withToken($login->json('token'))
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'ayesha@example.test');

        $this->postJson('/api/v1/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::query()->create([
            'name' => 'Ayesha Khan',
            'email' => 'ayesha@example.test',
            'password' => 'password123',
        ]);

        $this->postJson('/api/v1/login', [
            'emailOrPhone' => 'ayesha@example.test',
            'password' => 'incorrect',
        ])->assertUnauthorized();
    }

    public function test_profile_updates_ignore_unvalidated_privileged_fields(): void
    {
        $user = User::factory()->create(['city' => 'Lahore']);

        $this->actingAs($user)
            ->putJson('/api/v1/user', [
                'name' => 'Ayesha Khan',
                'city' => 'Islamabad',
                'is_admin' => true,
            ])
            ->assertOk()
            ->assertJsonPath('user.city', 'Islamabad');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Ayesha Khan',
            'is_admin' => false,
        ]);
    }
}
