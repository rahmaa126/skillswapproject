<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class DiscoverPageTest extends TestCase
{
    public function test_guest_can_access_discover_page(): void
    {
        $response = $this->get(route('user.discover'));

        $response->assertStatus(200);
        $response->assertSee('Discover Skills & People');
        $response->assertSee('Pengguna Terdaftar');
    }

    public function test_authenticated_user_can_access_discover_page(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('user.discover'));

        $response->assertStatus(200);
        $response->assertSee('Discover Skills & People');
        $response->assertSee('Semua Keahlian');
        $response->assertSee('Semua Level');
        $response->assertSee('Match Tertinggi');
    }

    public function test_admin_and_super_admin_are_not_displayed_on_discover_page(): void
    {
        $response = $this->get(route('user.discover'));

        $response->assertStatus(200);
        $response->assertDontSee('Super Administrator');
        $response->assertDontSee('admin_skillswap');
        $response->assertDontSee('Admin SkillSwap');
    }
}
