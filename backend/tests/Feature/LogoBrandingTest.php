<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class LogoBrandingTest extends TestCase
{
    public function test_logo_image_files_exist_in_public_directory(): void
    {
        $this->assertFileExists(public_path('images/logo-light.png'));
        $this->assertFileExists(public_path('images/logo-dark.png'));
    }

    public function test_login_page_renders_light_logo_on_dark_background(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('images/logo-light.png');
    }

    public function test_register_page_renders_light_logo_on_dark_background(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertSee('images/logo-light.png');
    }

    public function test_landing_page_renders_light_logo_in_dark_navbar(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('images/logo-light.png');
    }

    public function test_user_pages_render_light_logo_in_dark_sidebar(): void
    {
        $user = User::where('role', 'user')->first() ?? User::factory()->create(['role' => 'user']);

        $routes = [
            route('user.dashboard'),
            route('user.discover'),
            route('user.battle'),
            route('user.chat'),
            route('user.profile'),
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($user)->get($route);
            $response->assertStatus(200);
            $response->assertSee('images/logo-light.png');
        }
    }

    public function test_logo_blade_component_renders_correct_variants(): void
    {
        $lightRender = Blade::render('<x-logo variant="light" height="40px" />');
        $this->assertStringContainsString('logo-light.png', $lightRender);
        $this->assertStringNotContainsString('logo-dark.png', $lightRender);

        $darkRender = Blade::render('<x-logo variant="dark" height="40px" />');
        $this->assertStringContainsString('logo-dark.png', $darkRender);
        $this->assertStringNotContainsString('logo-light.png', $darkRender);

        $autoRender = Blade::render('<x-logo variant="auto" />');
        $this->assertStringContainsString('logo-light.png', $autoRender);
        $this->assertStringContainsString('logo-dark.png', $autoRender);
        $this->assertStringContainsString('prefers-color-scheme: dark', $autoRender);
    }
}
