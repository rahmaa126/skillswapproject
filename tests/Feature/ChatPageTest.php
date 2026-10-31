<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ChatPageTest extends TestCase
{
    public function test_guest_can_access_chat_page(): void
    {
        $response = $this->get(route('user.chat'));

        $response->assertStatus(200);
        $response->assertSee('Messages &amp; Exchanges', false);
        $response->assertSee('ACTIVE CONNECTIONS');
        $response->assertSee('ALL DISCUSSIONS (0)');
        $response->assertSee('Belum ada percakapan');
        $response->assertSee('Buka Discover');
        $response->assertSee('Pilih percakapan untuk mulai mengobrol');
        $response->assertSee('Temukan Partner di Discover');
    }

    public function test_authenticated_user_can_access_chat_page(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('user.chat'));

        $response->assertStatus(200);
        $response->assertSee('Messages &amp; Exchanges', false);
        $response->assertSee('ACTIVE CONNECTIONS');
    }

    public function test_authenticated_user_can_send_chat_message(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        $response = $this->actingAs($user1)->post(route('user.chat.send'), [
            'conversation_id' => $conversation->id,
            'body' => 'Tes kirim pesan fitur chat!',
        ]);

        $response->assertRedirect(route('user.chat', ['conversation_id' => $conversation->id]));

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $user1->id,
            'body' => 'Tes kirim pesan fitur chat!',
        ]);
    }

    public function test_authenticated_user_can_send_image_attachment(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        $file = UploadedFile::fake()->image('screenshot.png', 200, 200);

        $response = $this->actingAs($user1)->postJson(route('user.chat.send'), [
            'conversation_id' => $conversation->id,
            'file' => $file,
            'body' => 'Lihat gambar ini',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $user1->id,
            'type' => 'image',
        ]);
    }

    public function test_authenticated_user_can_send_document_attachment(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        $file = UploadedFile::fake()->create('laporan.pdf', 300, 'application/pdf');

        $response = $this->actingAs($user1)->postJson(route('user.chat.send'), [
            'conversation_id' => $conversation->id,
            'file' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $user1->id,
            'type' => 'document',
        ]);
    }

    public function test_authenticated_user_can_send_voice_note(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        $audio = UploadedFile::fake()->create('voicenote.webm', 150, 'audio/webm');

        $response = $this->actingAs($user1)->postJson(route('user.chat.send'), [
            'conversation_id' => $conversation->id,
            'audio' => $audio,
            'duration' => 15,
            'type' => 'audio',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $user1->id,
            'type' => 'audio',
        ]);
    }

    public function test_authenticated_user_can_log_video_call(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        $response = $this->actingAs($user1)->postJson(route('user.chat.videoCallLog'), [
            'conversation_id' => $conversation->id,
            'duration_seconds' => 185,
            'status' => 'completed',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $user1->id,
            'type' => 'video_call',
        ]);
    }

    public function test_user_can_initiate_video_call_and_partner_receives_it(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        // User 1 initiates call to User 2
        $initResponse = $this->actingAs($user1)->postJson(route('user.chat.videoCallInitiate'), [
            'conversation_id' => $conversation->id,
        ]);

        $initResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $callId = $initResponse->json('call.id');
        $this->assertNotNull($callId);

        // User 2 polls for incoming call
        $incomingResponse = $this->actingAs($user2)->getJson(route('user.chat.videoCallIncoming'));
        $incomingResponse->assertStatus(200)
            ->assertJson([
                'incoming' => true,
                'call' => [
                    'id' => $callId,
                    'conversation_id' => $conversation->id,
                ],
            ]);

        // User 1 checks call status (still calling)
        $statusResponse = $this->actingAs($user1)->getJson(route('user.chat.videoCallStatus', ['id' => $callId]));
        $statusResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'call_status' => 'calling',
            ]);

        // User 2 accepts the call
        $acceptResponse = $this->actingAs($user2)->postJson(route('user.chat.videoCallRespond', ['id' => $callId]), [
            'action' => 'accept',
        ]);
        $acceptResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        // User 1 checks status again (now accepted)
        $statusAfterAccept = $this->actingAs($user1)->getJson(route('user.chat.videoCallStatus', ['id' => $callId]));
        $statusAfterAccept->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'call_status' => 'accepted',
            ]);

        // User 1 ends the call with 45 seconds duration
        $endResponse = $this->actingAs($user1)->postJson(route('user.chat.videoCallRespond', ['id' => $callId]), [
            'action' => 'end',
            'duration_seconds' => 45,
        ]);
        $endResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        // Assert message recorded in conversation
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'type' => 'video_call',
        ]);
    }

    public function test_partner_can_reject_video_call(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        $initResponse = $this->actingAs($user1)->postJson(route('user.chat.videoCallInitiate'), [
            'conversation_id' => $conversation->id,
        ]);
        $callId = $initResponse->json('call.id');

        // User 2 rejects the call
        $rejectResponse = $this->actingAs($user2)->postJson(route('user.chat.videoCallRespond', ['id' => $callId]), [
            'action' => 'reject',
        ]);
        $rejectResponse->assertStatus(200);

        // Status check reflects rejection
        $statusResponse = $this->actingAs($user1)->getJson(route('user.chat.videoCallStatus', ['id' => $callId]));
        $statusResponse->assertStatus(200)
            ->assertJson([
                'call_status' => 'rejected',
            ]);
    }

    public function test_video_call_daily_limit_enforced_at_two_calls(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        // Bersihkan panggilan hari ini agar test terisolasi
        CallSession::where('caller_id', $user1->id)->delete();

        // Panggilan ke-1: Berhasil
        $call1 = $this->actingAs($user1)->postJson(route('user.chat.videoCallInitiate'), [
            'conversation_id' => $conversation->id,
        ]);
        $call1->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'remaining_calls' => 1,
            ]);

        // Tandai panggilan ke-1 selesai
        CallSession::where('id', $call1->json('call.id'))->update(['status' => 'ended', 'duration_seconds' => 100]);

        // Panggilan ke-2: Berhasil
        $call2 = $this->actingAs($user1)->postJson(route('user.chat.videoCallInitiate'), [
            'conversation_id' => $conversation->id,
        ]);
        $call2->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'remaining_calls' => 0,
            ]);

        // Panggilan ke-3 pada hari yang sama: Ditolak dengan batas kuota harian tercapai
        $call3 = $this->actingAs($user1)->postJson(route('user.chat.videoCallInitiate'), [
            'conversation_id' => $conversation->id,
        ]);
        $call3->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'remaining_calls' => 0,
            ])
            ->assertJsonFragment([
                'message' => 'Batas panggilan harian tercapai. Anda hanya dapat melakukan 2 panggilan video per hari.',
            ]);
    }

    public function test_video_call_duration_capped_at_thirty_minutes(): void
    {
        $user1 = User::first();
        $user2 = User::skip(1)->first();

        $userOneId = min($user1->id, $user2->id);
        $userTwoId = max($user1->id, $user2->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        // Reset calling session
        CallSession::where('caller_id', $user1->id)->delete();

        $call = $this->actingAs($user1)->postJson(route('user.chat.videoCallInitiate'), [
            'conversation_id' => $conversation->id,
        ]);
        $callId = $call->json('call.id');

        // Terima panggilan
        $this->actingAs($user2)->postJson(route('user.chat.videoCallRespond', ['id' => $callId]), [
            'action' => 'accept',
        ]);

        // Coba akhiri dengan durasi 3600 detik (1 jam / melebihi 30 menit)
        $endResponse = $this->actingAs($user1)->postJson(route('user.chat.videoCallRespond', ['id' => $callId]), [
            'action' => 'end',
            'duration_seconds' => 3600,
        ]);

        $endResponse->assertStatus(200);

        // Cek database harus di-cap maksimal 1800 detik (30 menit)
        $this->assertDatabaseHas('call_sessions', [
            'id' => $callId,
            'duration_seconds' => 1800,
        ]);
    }
}
