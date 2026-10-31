<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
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
}
