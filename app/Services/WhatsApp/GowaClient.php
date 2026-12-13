<?php

namespace App\Services\WhatsApp;

use App\Services\WhatsApp\Exceptions\GowaAlreadyLoggedInException;
use App\Services\WhatsApp\Exceptions\GowaAuthenticationException;
use App\Services\WhatsApp\Exceptions\GowaRequestException;
use App\Services\WhatsApp\Exceptions\GowaUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GowaClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $basicAuth = null,
        private readonly int $timeout = 15,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function devices(): array
    {
        return $this->send(fn (): Response => $this->request()->get('/devices'));
    }

    /**
     * @return array<string, mixed>
     */
    public function addDevice(
        string $deviceId,
        ?string $webhookUrl = null,
        ?string $webhookSecret = null,
        ?string $webhookEvents = null,
    ): array {
        return $this->send(fn (): Response => $this->request()->post('/devices', array_filter([
            'device_id' => $deviceId,
            'webhook_url' => $webhookUrl,
            'webhook_secret' => $webhookSecret,
            'webhook_events' => $webhookEvents,
        ], fn (mixed $value): bool => $value !== null)));
    }

    /**
     * Point an existing device slot at this app's webhook endpoint.
     *
     * @return array<string, mixed>
     */
    public function updateDeviceWebhook(
        string $deviceId,
        string $webhookUrl,
        ?string $webhookSecret = null,
        ?string $webhookEvents = null,
    ): array {
        return $this->send(fn (): Response => $this->request()->patch(
            '/devices/'.rawurlencode($deviceId).'/webhook',
            array_filter([
                'webhook_url' => $webhookUrl,
                'webhook_secret' => $webhookSecret,
                'webhook_events' => $webhookEvents,
            ], fn (mixed $value): bool => $value !== null),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function login(string $deviceId): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->get('/app/login'));
    }

    /**
     * @return array<string, mixed>
     */
    public function loginWithCode(string $deviceId, string $phoneNumber): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->get('/app/login-with-code', [
            'phone' => $phoneNumber,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function status(string $deviceId): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->get('/app/status'));
    }

    public function logout(string $deviceId): void
    {
        $this->send(fn (): Response => $this->request($deviceId)->get('/app/logout'));
    }

    public function removeDevice(string $deviceId): void
    {
        $this->send(fn (): Response => $this->request()->delete('/devices/'.rawurlencode($deviceId)));
    }

    /**
     * Fetch a GOWA asset such as the QR image behind basic auth.
     *
     * @return array{content: string, content_type: string}
     */
    public function download(string $url): array
    {
        try {
            $request = Http::timeout($this->timeout);
            $credentials = $this->credentials();

            if ($credentials !== null) {
                $request = $request->withBasicAuth($credentials[0], $credentials[1]);
            }

            $response = $request->get($url);
        } catch (ConnectionException $exception) {
            throw new GowaUnavailableException('GOWA tidak dapat dihubungi: '.$exception->getMessage(), previous: $exception);
        }

        if (! $response->successful()) {
            throw new GowaRequestException('HTTP_'.$response->status(), 'Gagal mengambil aset GOWA.', $response->status());
        }

        return [
            'content' => $response->body(),
            'content_type' => $response->header('Content-Type') ?: 'application/octet-stream',
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function chats(string $deviceId, array $query = []): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->get('/chats', $query));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function messages(string $deviceId, string $chatJid, array $query = []): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->get(
            '/chat/'.rawurlencode($chatJid).'/messages',
            $query,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function groupParticipants(string $deviceId, string $groupJid): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->get('/group/participants', [
            'group_id' => $groupJid,
        ]));
    }

    /**
     * @param  array<int, string>  $mentions
     * @return array<string, mixed>
     */
    public function sendMessage(string $deviceId, string $chatJid, string $message, ?string $replyMessageId = null, array $mentions = []): array
    {
        return $this->send(fn (): Response => $this->request($deviceId)->post('/send/message', array_filter([
            'phone' => $chatJid,
            'message' => $message,
            'reply_message_id' => $replyMessageId,
            'mentions' => $mentions !== [] ? array_values($mentions) : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '')));
    }

    /**
     * Resolve a contact or group avatar URL from GOWA.
     *
     * GOWA answers 404 (AVATAR_NOT_SET) or 403 (AVATAR_HIDDEN) when there is
     * nothing to show, which is not an error for callers of this method.
     */
    public function avatarUrl(string $deviceId, string $chatJid): ?string
    {
        try {
            $response = $this->request($deviceId)->get('/user/avatar', [
                'phone' => $chatJid,
                'is_preview' => true,
            ]);
        } catch (ConnectionException $exception) {
            throw new GowaUnavailableException('GOWA tidak dapat dihubungi: '.$exception->getMessage(), previous: $exception);
        }

        if (in_array($response->status(), [403, 404], true)) {
            return null;
        }

        $results = $this->send(fn (): Response => $response);
        $url = $results['url'] ?? null;

        return is_string($url) && trim($url) !== '' ? $url : null;
    }

    /**
     * Send an image attachment through GOWA.
     *
     * @return array<string, mixed>
     */
    public function sendImage(string $deviceId, string $chatJid, string $contents, string $filename, ?string $caption = null, ?string $replyMessageId = null): array
    {
        return $this->send(fn (): Response => $this->baseRequest($deviceId)
            ->attach('image', $contents, $filename)
            ->post('/send/image', array_filter([
                'phone' => $chatJid,
                'caption' => $caption,
                'reply_message_id' => $replyMessageId,
            ], fn (mixed $value): bool => $value !== null && $value !== '')));
    }

    /**
     * Send a document attachment through GOWA.
     *
     * @return array<string, mixed>
     */
    public function sendFile(string $deviceId, string $chatJid, string $contents, string $filename, ?string $caption = null, ?string $replyMessageId = null): array
    {
        return $this->send(fn (): Response => $this->baseRequest($deviceId)
            ->attach('file', $contents, $filename)
            ->post('/send/file', array_filter([
                'phone' => $chatJid,
                'caption' => $caption,
                'reply_message_id' => $replyMessageId,
            ], fn (mixed $value): bool => $value !== null && $value !== '')));
    }

    /**
     * Star or unstar a stored GOWA message.
     */
    public function setMessageStarred(string $deviceId, string $chatJid, string $messageId, bool $starred): void
    {
        $action = $starred ? 'star' : 'unstar';

        $this->send(fn (): Response => $this->request($deviceId)->post(
            '/message/'.rawurlencode($messageId).'/'.$action,
            ['phone' => $chatJid],
        ));
    }

    /**
     * Ask GOWA to download (and cache) the media of a stored message.
     *
     * @return array{file_url: string, filename: string|null, media_type: string|null}
     */
    public function downloadMedia(string $deviceId, string $chatJid, string $messageId): array
    {
        $results = $this->send(fn (): Response => $this->request($deviceId)->get(
            '/message/'.rawurlencode($messageId).'/download',
            ['phone' => $chatJid],
        ));

        $fileUrl = $results['file_url'] ?? null;

        if (! is_string($fileUrl) || trim($fileUrl) === '') {
            throw new GowaRequestException('MEDIA_URL_MISSING', 'GOWA tidak mengembalikan URL media.', 404);
        }

        return [
            'file_url' => $fileUrl,
            'filename' => isset($results['filename']) ? (string) $results['filename'] : null,
            'media_type' => isset($results['media_type']) ? (string) $results['media_type'] : null,
        ];
    }

    private function request(?string $deviceId = null): PendingRequest
    {
        return $this->baseRequest($deviceId)->asJson();
    }

    private function baseRequest(?string $deviceId = null): PendingRequest
    {
        $request = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->timeout($this->timeout);

        $credentials = $this->credentials();

        if ($credentials !== null) {
            $request = $request->withBasicAuth($credentials[0], $credentials[1]);
        }

        if ($deviceId !== null) {
            $request = $request->withHeaders(['X-Device-Id' => $deviceId]);
        }

        return $request;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function credentials(): ?array
    {
        if ($this->basicAuth === null || trim($this->basicAuth) === '') {
            return null;
        }

        $firstPair = explode(',', $this->basicAuth)[0];
        [$username, $password] = array_pad(explode(':', $firstPair, 2), 2, '');

        return [$username, $password];
    }

    /**
     * @param  callable(): Response  $callback
     * @return array<mixed>
     */
    private function send(callable $callback): array
    {
        try {
            $response = $callback();
        } catch (ConnectionException $exception) {
            throw new GowaUnavailableException('GOWA tidak dapat dihubungi: '.$exception->getMessage(), previous: $exception);
        }

        $payload = $response->json();
        $payload = is_array($payload) ? $payload : [];

        $code = isset($payload['code']) ? (string) $payload['code'] : '';
        $message = isset($payload['message']) ? (string) $payload['message'] : $response->body();

        if ($response->status() === 401) {
            throw new GowaAuthenticationException('Kredensial GOWA ditolak: '.$message);
        }

        if (str_contains(mb_strtolower($message), 'already logged in')) {
            throw new GowaAlreadyLoggedInException($message);
        }

        if (! $response->successful() || ($code !== '' && $code !== 'SUCCESS')) {
            throw new GowaRequestException(
                $code !== '' ? $code : 'HTTP_'.$response->status(),
                $message,
                $response->status(),
            );
        }

        $results = $payload['results'] ?? [];

        return is_array($results) ? $results : [];
    }
}
