<?php

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;

uses(RefreshDatabase::class);

function messageHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user)];
}

test('outsider cannot read a message while participants can', function () {
    $sender = User::factory()->create();
    $receiver = User::factory()->create();
    $outsider = User::factory()->create();
    $message = Message::create(['sender_id' => $sender->id, 'receiver_id' => $receiver->id, 'content' => 'private']);

    $this->withHeaders(messageHeaders($outsider))->getJson("/api/v1/messages/{$message->id}")->assertNotFound();
    $this->withHeaders(messageHeaders($sender))->getJson("/api/v1/messages/{$message->id}")->assertOk();
    $this->withHeaders(messageHeaders($receiver))->getJson("/api/v1/messages/{$message->id}")->assertOk();
});

test('outsider cannot list another users inbox', function () {
    $sender = User::factory()->create();
    $receiver = User::factory()->create();
    $outsider = User::factory()->create();
    Message::create(['sender_id' => $sender->id, 'receiver_id' => $receiver->id, 'content' => 'private']);

    $this->withHeaders(messageHeaders($outsider))->getJson("/api/v1/messages/getMessage/{$receiver->id}")->assertNotFound();
    $this->withHeaders(messageHeaders($receiver))->getJson("/api/v1/messages/getMessage/{$receiver->id}")->assertOk();
});

test('outsider cannot delete another users message', function () {
    $sender = User::factory()->create();
    $receiver = User::factory()->create();
    $outsider = User::factory()->create();
    $message = Message::create(['sender_id' => $sender->id, 'receiver_id' => $receiver->id, 'content' => 'private']);

    $this->withHeaders(messageHeaders($outsider))->deleteJson("/api/v1/messages/{$message->id}")->assertNotFound();
    $this->assertNotSoftDeleted($message);
    $this->withHeaders(messageHeaders($sender))->deleteJson("/api/v1/messages/{$message->id}")->assertOk();
});
