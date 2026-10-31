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
}
