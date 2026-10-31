<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    public function test_guest_can_access_profile_page(): void
    {
        $response = $this->get(route('user.profile'));

        $response->assertStatus(200);
        $response->assertSee('Profil &amp; Pengaturan Akun', false);
        $response->assertSee('Keahlian yang Diajarkan');
        $response->assertSee('Target Keahlian yang Dipelajari');
        $response->assertSee('Koleksi Lencana Kehormatan');
    }

    public function test_authenticated_user_can_access_profile_page(): void
    {
        $user = User::where('role', 'user')->first();

        $response = $this->actingAs($user)->get(route('user.profile'));

        $response->assertStatus(200);
        $response->assertSee($user->name);
        $response->assertSee('Gamifikasi &amp; Level XP', false);
    }

    public function test_authenticated_user_can_update_profile(): void
    {
        $user = User::where('role', 'user')->first();

        $response = $this->actingAs($user)->post(route('user.profile.update'), [
            'name' => 'Nama Baru Diperbarui',
            'location' => 'Jakarta Selatan',
            'bio' => 'Bio baru untuk profil testing',
            'phone' => '089911223344',
            'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
        ]);

        $response->assertRedirect(route('user.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru Diperbarui',
            'location' => 'Jakarta Selatan',
        ]);
    }

    public function test_authenticated_user_can_add_and_remove_skill(): void
    {
        $user = User::where('role', 'user')->first();
        $skill = Skill::first();

        // Add
        $addResponse = $this->actingAs($user)->post(route('user.profile.addSkill'), [
            'skill_id' => $skill->id,
            'type' => 'teach',
            'level' => 'advanced',
        ]);

        $addResponse->assertRedirect(route('user.profile'));
        $this->assertDatabaseHas('user_skills', [
            'user_id' => $user->id,
            'skill_id' => $skill->id,
            'type' => 'teach',
            'level' => 'advanced',
        ]);

        // Remove
        $removeResponse = $this->actingAs($user)->delete(route('user.profile.removeSkill', [
            'skillId' => $skill->id,
            'type' => 'teach',
        ]));

        $removeResponse->assertRedirect(route('user.profile'));
        $this->assertDatabaseMissing('user_skills', [
            'user_id' => $user->id,
            'skill_id' => $skill->id,
            'type' => 'teach',
        ]);
    }
}
