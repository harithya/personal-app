<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test']);
});

function replyChat(): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
}

test('sends a reply with the original gowa message id', function () {
    $chat = replyChat();
    $original = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'GOWA-ORIGINAL',
        'sender_jid' => '628123456789@s.whatsapp.net',
        'sender_name' => 'Dewi',
        'body' => 'Jadwal kelas minggu depan?',
    ]);

    Http::fake([
        'http://gowa.test/send/message' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['message_id' => 'GOWA-REPLY', 'status' => 'sent'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [
        'body' => 'Sudah saya kirim ya.',
        'reply_to_message_id' => $original->gowa_message_id,
    ])
        ->assertCreated()
        ->assertJsonPath('message.reply_to_message_id', 'GOWA-ORIGINAL')->assertJsonPath('message.reply_to_body', 'Jadwal kelas minggu depan?');

    Http::assertSent(fn ($request): bool => $request->url() === 'http://gowa.test/send/message'
        && $request['reply_message_id'] === 'GOWA-ORIGINAL');

    $message = WhatsAppMessage::query()->where('gowa_message_id', 'GOWA-REPLY')->sole();

    expect($message->reply_to_message_id)->toBe('GOWA-ORIGINAL')
        ->and($message->reply_to_sender_jid)->toBe($original->sender_jid)
        ->and($message->reply_to_body)->toBe('Jadwal kelas minggu depan?');
});

test('rejects a reply to a message that is not stored in the chat', function () {
    $chat = replyChat();

    Http::fake();

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [
        'body' => 'Halo',
        'reply_to_message_id' => 'UNKNOWN-MESSAGE',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reply_to_message_id');

    Http::assertNothingSent();
    expect(WhatsAppMessage::count())->toBe(0);
});
