<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VideoCallSignalingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ice_servers_endpoint_returns_stun_and_configured_turn(): void
    {
        $caller = User::factory()->create();

        config()->set('services.webrtc.stun_urls', ['stun:stun.l.google.com:19302']);
        config()->set('services.webrtc.turn_urls', ['turn:turn.example.com:3478']);
        config()->set('services.webrtc.turn_username', 'demo-user');
        config()->set('services.webrtc.turn_credential', 'demo-pass');

        Sanctum::actingAs($caller);
        $response = $this->getJson('/api/v1/chat/video-call/ice-servers');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'has_turn' => true,
            ])
            ->assertJsonFragment([
                'urls' => 'turn:turn.example.com:3478',
                'username' => 'demo-user',
                'credential' => 'demo-pass',
            ]);
    }

    public function test_initiate_closes_prior_calling_session_and_supports_async_offer_update(): void
    {
        $caller = User::factory()->create();
        $receiver = User::factory()->create();

        $conversation = Conversation::create([
            'user_one_id' => min($caller->id, $receiver->id),
            'user_two_id' => max($caller->id, $receiver->id),
            'last_message_at' => now(),
        ]);

        Sanctum::actingAs($caller);
        $first = $this->postJson('/api/v1/chat/video-call/initiate', [
            'conversation_id' => $conversation->id,
        ]);
        $first->assertStatus(200);
        $firstId = $first->json('call.id');

        // Immediate double-tap within 3 seconds reuses the active calling session
        $debounced = $this->postJson('/api/v1/chat/video-call/initiate', [
            'conversation_id' => $conversation->id,
        ]);
        $debounced->assertStatus(200);
        $this->assertSame($firstId, $debounced->json('call.id'));

        // A prior calling session older than 3 seconds is closed as missed when re-initiating
        CallSession::whereKey($firstId)->update(['created_at' => now()->subSeconds(10)]);

        $second = $this->postJson('/api/v1/chat/video-call/initiate', [
            'conversation_id' => $conversation->id,
        ]);
        $second->assertStatus(200);
        $secondId = $second->json('call.id');
        $this->assertNotSame($firstId, $secondId);

        $this->assertDatabaseHas('call_sessions', [
            'id' => $firstId,
            'status' => 'missed',
        ]);
        $this->assertDatabaseHas('call_sessions', [
            'id' => $secondId,
            'status' => 'calling',
        ]);

        $offerPayload = json_encode(['type' => 'offer', 'sdp' => 'v=0-fake-offer']);
        $offerResp = $this->postJson("/api/v1/chat/video-call/{$secondId}/offer", [
            'offer_sdp' => $offerPayload,
        ]);

        $offerResp->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertDatabaseHas('call_sessions', [
            'id' => $secondId,
            'offer_sdp' => $offerPayload,
        ]);
    }

    public function test_ice_candidate_requires_participant_and_appends_candidates_atomically(): void
    {
        $caller = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();

        $conversation = Conversation::create([
            'user_one_id' => min($caller->id, $receiver->id),
            'user_two_id' => max($caller->id, $receiver->id),
            'last_message_at' => now(),
        ]);

        $call = CallSession::create([
            'conversation_id' => $conversation->id,
            'caller_id' => $caller->id,
            'receiver_id' => $receiver->id,
            'room_id' => 'room_test_1',
            'status' => 'calling',
        ]);

        Sanctum::actingAs($outsider);
        $forbidden = $this->postJson("/api/v1/chat/video-call/{$call->id}/ice-candidate", [
            'candidate' => '{"candidate":"fake"}',
        ]);
        $forbidden->assertStatus(403);

        Sanctum::actingAs($caller);
        $this->postJson("/api/v1/chat/video-call/{$call->id}/ice-candidate", [
            'candidate' => '{"candidate":"caller-ice-1"}',
        ])->assertStatus(200);

        Sanctum::actingAs($receiver);
        $this->postJson("/api/v1/chat/video-call/{$call->id}/ice-candidate", [
            'candidate' => '{"candidate":"receiver-ice-1"}',
        ])->assertStatus(200);

        $fresh = $call->fresh();
        $this->assertCount(2, $fresh->candidates);
        $this->assertSame($caller->id, $fresh->candidates[0]['sender_id']);
        $this->assertSame($receiver->id, $fresh->candidates[1]['sender_id']);
    }

    public function test_respond_prevents_accepting_ended_call_and_avoids_duplicate_end_messages(): void
    {
        $caller = User::factory()->create();
        $receiver = User::factory()->create();

        $conversation = Conversation::create([
            'user_one_id' => min($caller->id, $receiver->id),
            'user_two_id' => max($caller->id, $receiver->id),
            'last_message_at' => now(),
        ]);

        $call = CallSession::create([
            'conversation_id' => $conversation->id,
            'caller_id' => $caller->id,
            'receiver_id' => $receiver->id,
            'room_id' => 'room_test_2',
            'status' => 'calling',
        ]);

        Sanctum::actingAs($caller);
        $this->postJson("/api/v1/chat/video-call/{$call->id}/respond", [
            'action' => 'end',
            'duration_seconds' => 0,
        ])->assertStatus(200);

        // Second end call should not create a duplicate video_call message
        Sanctum::actingAs($receiver);
        $this->postJson("/api/v1/chat/video-call/{$call->id}/respond", [
            'action' => 'end',
            'duration_seconds' => 0,
        ])->assertStatus(200);

        $this->assertSame(
            1,
            Message::where('conversation_id', $conversation->id)->where('type', 'video_call')->count()
        );

        // Receiver cannot accept an ended call
        $lateAccept = $this->postJson("/api/v1/chat/video-call/{$call->id}/respond", [
            'action' => 'accept',
        ]);
        $lateAccept->assertStatus(409)
            ->assertJson([
                'status' => 'error',
                'call_status' => 'ended',
            ]);
    }

    public function test_mobile_signed_room_url_authenticates_participant_and_blocks_unsigned(): void
    {
        $caller = User::factory()->create();
        $receiver = User::factory()->create();

        $conversation = Conversation::create([
            'user_one_id' => min($caller->id, $receiver->id),
            'user_two_id' => max($caller->id, $receiver->id),
            'last_message_at' => now(),
        ]);

        $call = CallSession::create([
            'conversation_id' => $conversation->id,
            'caller_id' => $caller->id,
            'receiver_id' => $receiver->id,
            'room_id' => 'room_test_3',
            'status' => 'calling',
        ]);

        // Unsigned request must fail 403
        $this->get("/mobile/video-call/{$call->id}?uid={$receiver->id}")
            ->assertStatus(403);

        Sanctum::actingAs($receiver);
        $urlResp = $this->postJson("/api/v1/chat/video-call/{$call->id}/room-url");
        $urlResp->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $signedPath = $urlResp->json('signed_path');
        $this->assertNotEmpty($signedPath);

        $roomResp = $this->get($signedPath);
        $roomResp->assertStatus(200)
            ->assertSee('SkillSwap Video Call')
            ->assertSee("const CALL_ID = {$call->id};", false);
    }
}
