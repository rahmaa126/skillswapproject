<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SkillSwapApiFeatureTest extends TestCase
{
    public function test_can_fetch_categories(): void
    {
        $response = $this->getJson('/api/v1/categories');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => ['id', 'name', 'skills_count'],
                ],
            ]);
    }

    public function test_can_login_and_get_token(): void
    {
        $user = User::factory()->create([
            'email' => 'api_login_test_'.time().'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => 'user',
            'xp' => 200,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'xp', 'xp_tier', 'level'],
                    'token',
                ],
            ]);

        $user->tokens()->delete();
        $user->delete();
    }

    public function test_authenticated_user_can_access_me_endpoint(): void
    {
        $user = User::factory()->create([
            'email' => 'api_me_test_'.time().'@example.com',
            'email_verified_at' => now(),
            'role' => 'user',
            'xp' => 200,
        ]);
        $user->refresh();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'email' => $user->email,
                    ],
                    'can_battle' => true,
                ],
            ]);

        $user->tokens()->delete();
        $user->delete();
    }

    public function test_user_below_tier_50_cannot_enter_battle_queue(): void
    {
        $user = User::factory()->create([
            'email' => 'api_tier_test_'.time().'@example.com',
            'email_verified_at' => now(),
            'role' => 'user',
            'xp' => 0,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/battles/queue/join', [
            'skill_id' => 1,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'error',
            ]);

        $user->tokens()->delete();
        $user->delete();
    }
}
