<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Tests\TestCase;

class BattlePageTest extends TestCase
{
    public function test_guest_can_access_battle_page(): void
    {
        $response = $this->get(route('user.battle'));

        $response->assertStatus(200);
        $response->assertSee('Battle Arena 1v1');
        $response->assertSee('Duel Soal 1v1');
        $response->assertSee('SMART MATCHING');
        $response->assertSee('Pilih Skill & Matchmaking', false);
        $response->assertSee('0 Skill Kamu');
        $response->assertSee('Belum Ada Skill Terdaftar');
        $response->assertSee('Tantang Pengguna Lain Secara Langsung');
        $response->assertSee('Kirim Tantangan Duel');
        $response->assertSee('Rekan Komunitas yang Siap Ditandingi');
    }

    public function test_authenticated_user_can_access_battle_page(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('user.battle'));

        $response->assertStatus(200);
        $response->assertSee('Battle Arena 1v1');
        $response->assertSee('Duel Soal 1v1');
        $response->assertSee('Riwayat Duel');
    }

    public function test_authenticated_user_can_quick_add_skill(): void
    {
        $user = User::where('role', 'user')->first();
        $skill = Skill::first();

        $response = $this->actingAs($user)->post(route('user.battle.quickAddSkill'), [
            'skill_id' => $skill->id,
            'level' => 'intermediate',
        ]);

        $response->assertRedirect(route('user.battle'));
        $this->assertDatabaseHas('user_skills', [
            'user_id' => $user->id,
            'skill_id' => $skill->id,
            'type' => 'teach',
        ]);
    }
}
