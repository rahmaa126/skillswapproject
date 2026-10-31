<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Notification;
use App\Models\Skill;
use App\Models\SwapSession;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SwapRequestAndNotificationTest extends TestCase
{
    protected User $userA;

    protected User $userB;

    protected Skill $skill1;

    protected Skill $skill2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create([
            'name' => 'User Pengaju',
            'email' => 'pengaju_'.uniqid().'@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
            'is_active' => 1,
            'email_verified_at' => now(),
        ]);

        $this->userB = User::factory()->create([
            'name' => 'User Penerima',
            'email' => 'penerima_'.uniqid().'@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
            'is_active' => 1,
            'email_verified_at' => now(),
        ]);

        $skills = Skill::where('is_active', 1)->take(2)->get();
        $this->skill1 = $skills[0];
        $this->skill2 = $skills[1];
    }

    protected function tearDown(): void
    {
        // Bersihkan swap sessions yang dibuat
        SwapSession::whereIn('requester_id', [$this->userA->id, $this->userB->id])
            ->orWhereIn('partner_id', [$this->userA->id, $this->userB->id])
            ->delete();

        Notification::whereIn('user_id', [$this->userA->id, $this->userB->id])->delete();

        Conversation::whereIn('user_one_id', [$this->userA->id, $this->userB->id])
            ->orWhereIn('user_two_id', [$this->userA->id, $this->userB->id])
            ->delete();

        $this->userA->delete();
        $this->userB->delete();

        parent::tearDown();
    }

    public function test_user_can_submit_swap_request_and_generates_notification_for_partner(): void
    {
        $response = $this->actingAs($this->userA)->postJson(route('user.swaps.request'), [
            'partner_id' => $this->userB->id,
            'requester_skill_id' => $this->skill1->id,
            'partner_skill_id' => $this->skill2->id,
            'message' => 'Halo User B, mari kita barter skill!',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
            ]);

        // Cek data di database swap_sessions
        $this->assertDatabaseHas('swap_sessions', [
            'requester_id' => $this->userA->id,
            'partner_id' => $this->userB->id,
            'requester_skill_id' => $this->skill1->id,
            'partner_skill_id' => $this->skill2->id,
            'status' => 'pending',
        ]);

        // Cek notifikasi terkirim ke User B (Penerima)
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->userB->id,
            'title' => 'Ajakan Swap Skill Baru! 🤝',
            'is_read' => 0,
        ]);
    }

    public function test_partner_can_accept_swap_request(): void
    {
        // 1. Buat swap pending
        $swap = SwapSession::create([
            'requester_id' => $this->userA->id,
            'partner_id' => $this->userB->id,
            'requester_skill_id' => $this->skill1->id,
            'partner_skill_id' => $this->skill2->id,
            'message' => 'Tukar skill yuk',
            'status' => 'pending',
        ]);

        // 2. User B (Penerima) menyetujui swap
        $response = $this->actingAs($this->userB)->postJson(route('user.swaps.accept', $swap->id));

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        // Cek status swap menjadi accepted
        $swap->refresh();
        $this->assertSame('accepted', $swap->status);
        $this->assertNotNull($swap->accepted_at);
        $this->assertNotNull($swap->conversation_id);

        // Cek 2 pertemuan (SwapMeeting) terjadwal otomatis
        $this->assertCount(2, $swap->meetings);

        // Cek notifikasi persetujuan terkirim kembali ke User A (Pengaju)
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->userA->id,
            'title' => 'Ajakan Swap Disetujui! 🎉',
        ]);
    }

    public function test_partner_can_reject_swap_request(): void
    {
        $swap = SwapSession::create([
            'requester_id' => $this->userA->id,
            'partner_id' => $this->userB->id,
            'requester_skill_id' => $this->skill1->id,
            'partner_skill_id' => $this->skill2->id,
            'message' => 'Ajakan barter',
            'status' => 'pending',
        ]);

        // User B menolak swap
        $response = $this->actingAs($this->userB)->postJson(route('user.swaps.reject', $swap->id));

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $swap->refresh();
        $this->assertSame('rejected', $swap->status);

        // Notifikasi penolakan ke User A
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->userA->id,
            'title' => 'Permintaan Swap Ditolak',
        ]);
    }

    public function test_cannot_request_duplicate_active_swap(): void
    {
        SwapSession::create([
            'requester_id' => $this->userA->id,
            'partner_id' => $this->userB->id,
            'requester_skill_id' => $this->skill1->id,
            'partner_skill_id' => $this->skill2->id,
            'status' => 'pending',
        ]);

        // Mencoba kirim lagi
        $response = $this->actingAs($this->userA)->postJson(route('user.swaps.request'), [
            'partner_id' => $this->userB->id,
            'requester_skill_id' => $this->skill1->id,
            'partner_skill_id' => $this->skill2->id,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);
    }

    public function test_can_mark_all_notifications_as_read(): void
    {
        Notification::create([
            'user_id' => $this->userB->id,
            'title' => 'Tes Notif 1',
            'body' => 'Isi notif',
            'is_read' => 0,
        ]);

        Notification::create([
            'user_id' => $this->userB->id,
            'title' => 'Tes Notif 2',
            'body' => 'Isi notif 2',
            'is_read' => 0,
        ]);

        $response = $this->actingAs($this->userB)->postJson(route('user.notifications.markAllRead'));

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $unreadCount = Notification::where('user_id', $this->userB->id)->where('is_read', 0)->count();
        $this->assertSame(0, $unreadCount);
    }
}
