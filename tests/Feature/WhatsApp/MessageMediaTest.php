<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test', 'whatsapp.timeout' => 5]);
});

function mediaRouteFor(WhatsAppMessage $message): string
{
    $chat = $message->chat;

    return route('app.whatsapp.messages.media', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
        'message' => $message->id,
    ]);
}

function mediaMessage(string $type = 'image', string $filename = 'photo.jpg'): WhatsAppMessage
{
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);

    $factory = WhatsAppMessage::factory()->for($chat, 'chat');

    return ($type === 'document' ? $factory->document($filename) : $factory->image($filename))->create();
}

function fakeMediaGateway(string $filename, string $contentType = 'image/jpeg'): void
{
    Http::fake([
        'http://gowa.test/message/*/download*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'status' => 'Media downloaded successfully',
                'media_type' => 'image',
                'filename' => $filename,
                'file_url' => 'http://gowa.test/statics/media/'.$filename,
            ],
        ]),
        'http://gowa.test/statics/*' => Http::response('fake-media-bytes', 200, ['Content-Type' => $contentType]),
    ]);
}

test('streams image media inline', function () {
    $message = mediaMessage('image', 'photo.jpg');
    fakeMediaGateway('photo.jpg');

    $this->get(mediaRouteFor($message))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('Content-Disposition', 'inline; filename="photo.jpg"')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertSee('fake-media-bytes');

    Http::assertSent(fn ($request): bool => str_contains($request->url(), '/message/'.$message->gowa_message_id.'/download')
        && $request['phone'] === $message->chat->jid);
});

test('serves documents as attachments with their filename', function () {
    $message = mediaMessage('document', 'laporan.pdf');
    fakeMediaGateway('laporan.pdf', 'application/pdf');

    $this->get(mediaRouteFor($message))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="laporan.pdf"');
});

test('returns 404 when gowa cannot provide the media', function () {
    $message = mediaMessage();

    Http::fake([
        'http://gowa.test/message/*/download*' => Http::response([
            'code' => 'MEDIA_NOT_FOUND',
            'message' => 'media not found',
        ], 404),
    ]);

    $this->get(mediaRouteFor($message))->assertNotFound();
});

test('returns 404 without calling gowa when the device is disconnected', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();
    $message = WhatsAppMessage::factory()->for($chat, 'chat')->image()->create();

    Http::fake();

    $this->get(mediaRouteFor($message))->assertNotFound();

    Http::assertNothingSent();
});

test('returns 404 for a message from another chat', function () {
    $message = mediaMessage();

    Http::fake();

    $this->get(route('app.whatsapp.messages.media', [
        'device' => $message->chat->device->gowa_device_id,
        'chat' => $message->chat->jid,
        'message' => $message->id + 1000,
    ]))->assertNotFound();
});

test('stores media metadata while syncing messages', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [['jid' => $chat->jid, 'name' => $chat->name]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'data' => [
                    [
                        'id' => 'MEDIA-1',
                        'content' => '',
                        'is_from_me' => false,
                        'media_type' => 'document',
                        'filename' => 'faktur.pdf',
                        'file_length' => 4096,
                        'timestamp' => '2026-11-29T05:00:00Z',
                    ],
                ],
            ],
        ]),
    ]);

    $this->get(route('app.whatsapp.chat', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))->assertOk();

    $message = WhatsAppMessage::sole();

    expect($message->type)->toBe('document')
        ->and($message->media_filename)->toBe('faktur.pdf')
        ->and($message->media_size)->toBe(4096);
});

test('serves svg images as attachments with nosniff', function () {
    $message = mediaMessage('image', 'vector.svg');
    fakeMediaGateway('vector.svg', 'image/svg+xml; charset=utf-8');

    $this->get(mediaRouteFor($message))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="vector.svg"')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
