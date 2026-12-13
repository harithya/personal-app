<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Http\Resources\WhatsApp\DeviceResource;
use App\Http\Resources\WhatsApp\LabelResource;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Http\Resources\WhatsApp\MessageTemplateResource;
use App\Models\WhatsAppDevice;
use App\Models\Contact;
use App\Support\S3Url;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\LabelService;
use App\Services\WhatsApp\MessageService;
use App\Services\WhatsApp\TemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class WhatsAppController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly ChatService $chats,
        private readonly MessageService $messages,
        private readonly LabelService $labels,
        private readonly TemplateService $templates,
    ) {}

    public function index(Request $request): Response
    {
        return $this->render($request, device: null, chat: null);
    }

    public function device(Request $request, string $device): Response
    {
        return $this->render($request, device: $device, chat: null);
    }

    public function chat(Request $request, string $device, string $chat): Response
    {
        return $this->render($request, device: $device, chat: $chat);
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json($this->devices->notificationState($request->user()));
    }

    public function deviceSync(Request $request, string $device): JsonResponse
    {
        $deviceModel = $this->devices->findForUser($request->user(), $device);
        $deviceModel = $this->refreshStatusIfStale($deviceModel);

        $sync = $this->chats->chatsForDevice($deviceModel, $request->boolean('messages'));

        return response()->json([
            'chats' => ChatResource::collection($sync['chats'])->resolve(),
            'gateway_available' => $sync['gateway_available'],
            'device_status' => $deviceModel->status->value,
            ...$this->devices->notificationState($request->user()),
        ]);
    }

    public function sync(Request $request, string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);
        $deviceModel = $chatModel->device;

        if ($deviceModel !== null) {
            $deviceModel = $this->refreshStatusIfStale($deviceModel);
            $chatModel->setRelation('device', $deviceModel);
        }

        $gatewayAvailable = true;

        if ($deviceModel !== null && $request->boolean('fresh')) {
            $gatewayAvailable = $this->messages->refreshFromGowa($chatModel);
            $chatSync = $this->chats->chatsForDevice($deviceModel, true);
            $gatewayAvailable = $chatSync['gateway_available'] && $gatewayAvailable;
        } elseif ($deviceModel !== null) {
            // The open conversation keeps itself fresh: the chat list poll
            // advances last_message_at, this pulls the new messages right away
            // instead of waiting for the slower backfill to pick this chat.
            $refreshed = $this->messages->refreshIfStale($chatModel);

            if ($refreshed !== null) {
                $gatewayAvailable = $refreshed;
                $chatModel->refresh();
            }
        }

        // The open conversation is visible, so its unread badge clears.
        if ($chatModel->unread_count > 0) {
            $this->chats->markRead($chatModel);
        }

        $chats = $deviceModel === null
            ? collect()
            : $this->chats->storedChatsForDevice($deviceModel);

        return response()->json([
            'chat' => (new ChatResource($chatModel))->resolve(),
            'chats' => ChatResource::collection($chats)->resolve(),
            'messages' => MessageResource::collection($this->messages->recentMessages($chatModel))->resolve(),
            'gateway_available' => $gatewayAvailable,
            'device_status' => $deviceModel?->status->value,
        ]);
    }

    /**
     * A device can miss the pairing poll (dialog closed before the phone links)
     * and stay "pairing" while GOWA is actually logged in. That would make every
     * gateway read skip, so the sidebar never refreshes. Re-check at most once a
     * minute and let the poll continue when GOWA is unreachable.
     */
    private function refreshStatusIfStale(WhatsAppDevice $device): WhatsAppDevice
    {
        if ($device->isConnected()) {
            return $device;
        }

        if (! Cache::add('whatsapp:status-refresh:'.$device->id, true, 60)) {
            return $device;
        }

        try {
            return $this->devices->refreshStatus($device);
        } catch (GowaException) {
            return $device;
        }
    }

    private function render(Request $request, ?string $device, ?string $chat): Response
    {
        $devices = $this->devices->devicesForIndex($request->user());
        $activeDevice = $device === null ? null : $devices->firstWhere('gowa_device_id', $device);

        $chats = collect();
        $messages = collect();
        $activeChat = null;
        $gatewayAvailable = true;

        if ($activeDevice !== null) {
            // Page loads read the stored chat list; polling keeps it warm. The
            // gateway is only called when nothing is stored yet.
            $chats = $this->chats->storedChatsForDevice($activeDevice);
            $gatewayAvailable = $activeDevice->isConnected();

            if ($chats->isEmpty()) {
                $chatSync = $this->chats->chatsForDevice($activeDevice);
                $chats = $chatSync['chats'];
                $gatewayAvailable = $chatSync['gateway_available'];
            }

            if ($chat !== null) {
                $activeChat = $this->chats->resolveChat($request->user(), $activeDevice->gowa_device_id, $chat);
                $messageSync = $this->messages->messagesForChat($activeChat);
                $messages = $messageSync['messages'];
                $gatewayAvailable = $gatewayAvailable && $messageSync['gateway_available'];

                // Opening a conversation marks it as read, but a prefetched
                // page is not an open conversation yet.
                if ($activeChat->unread_count > 0 && ! $request->header('X-Inertia-Prefetch')) {
                    $this->chats->markRead($activeChat);
                }

                $chats = $this->chats->storedChatsForDevice($activeDevice);
            }
        }

        return Inertia::render('WhatsApp/Index', [
            'device' => $device,
            'chat' => $chat,
            'devices' => DeviceResource::collection($devices)->resolve(),
            'activeDevice' => $activeDevice === null ? null : (new DeviceResource($activeDevice))->resolve(),
            'chats' => ChatResource::collection($chats)->resolve(),
            'activeChat' => $activeChat === null ? null : (new ChatResource($activeChat))->resolve(),
            'messages' => MessageResource::collection($messages)->resolve(),
            'gatewayAvailable' => $gatewayAvailable,
            'unreadTotal' => $this->devices->totalUnread($request->user()),
            'labels' => LabelResource::collection($this->labels->all($request->user()))->resolve(),
            'templates' => MessageTemplateResource::collection($this->templates->all($request->user()))->resolve(),
            'savedContacts' => Contact::query()
                ->where('user_id', $request->user()->id)
                ->whereNotNull('phone_normalized')
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'avatar_url'])
                ->map(fn (Contact $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'phone' => $item->phone,
                    'avatar_url' => S3Url::sign($item->avatar_url),
                ])
                ->all(),
        ]);
    }
}
