<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\WhatsAppDeviceStatus;
use App\Enums\WhatsAppMessageDirection;
use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\Contact;
use App\Models\ContactOrganization;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppMessageTemplate;
use App\Services\Contacts\ContactLookupService;
use App\Services\Contacts\ContactService;
use App\Support\S3Url;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ContactService $contactService,
        private readonly ContactLookupService $contactLookup,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $devices = WhatsAppDevice::query()
            ->where('user_id', $user->id)
            ->withCount('chats')
            ->withSum(['chats as unread_count' => fn ($query) => $query->whereNull('archived_at')], 'unread_count')
            ->orderBy('name')
            ->get();

        $deviceIds = $devices->pluck('id');

        $connectedDevices = $devices->where('status', WhatsAppDeviceStatus::Connected)->count();
        $totalChats = WhatsAppChat::query()->whereIn('whatsapp_device_id', $deviceIds)->whereNull('archived_at')->count();
        $unreadTotal = (int) WhatsAppChat::query()->whereIn('whatsapp_device_id', $deviceIds)->whereNull('archived_at')->sum('unread_count');

        $totalContacts = Contact::query()->where('user_id', $user->id)->count();
        $totalOrganizations = ContactOrganization::query()->where('user_id', $user->id)->count();
        $totalTemplates = WhatsAppMessageTemplate::query()->where('user_id', $user->id)->count();

        $statuses = $this->contactService->statuses($user);
        $statusCounts = Contact::query()
            ->where('user_id', $user->id)
            ->whereNotNull('contact_status_id')
            ->select('contact_status_id', DB::raw('count(*) as aggregate'))
            ->groupBy('contact_status_id')
            ->pluck('aggregate', 'contact_status_id');

        $statusDistribution = $statuses->map(fn ($status): array => [
            ...(new ContactStatusResource($status))->resolve(),
            'count' => (int) ($statusCounts[$status->id] ?? 0),
        ])->all();

        $today = CarbonImmutable::today();
        $startDate = $today->subDays(6);

        $dailyRows = WhatsAppMessage::query()
            ->whereHas('chat', fn ($query) => $query->whereIn('whatsapp_device_id', $deviceIds))
            ->where('sent_at', '>=', $startDate->startOfDay())
            ->selectRaw('DATE(sent_at) as day, direction, COUNT(*) as aggregate')
            ->groupBy('day', 'direction')
            ->get();

        $dailyMap = [];

        foreach ($dailyRows as $row) {
            $day = (string) $row->getAttribute('day');
            $direction = $row->getAttribute('direction');
            $dirKey = $direction instanceof WhatsAppMessageDirection ? $direction->value : (string) $direction;
            $dailyMap[$day][$dirKey] = (int) $row->getAttribute('aggregate');
        }

        $activity = [];
        $incoming7d = 0;
        $outgoing7d = 0;

        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->addDays($i);
            $key = $date->toDateString();
            $in = $dailyMap[$key][WhatsAppMessageDirection::Incoming->value] ?? 0;
            $out = $dailyMap[$key][WhatsAppMessageDirection::Outgoing->value] ?? 0;
            $incoming7d += $in;
            $outgoing7d += $out;

            $activity[] = [
                'date' => $key,
                'label' => $date->translatedFormat('D'),
                'incoming' => $in,
                'outgoing' => $out,
                'total' => $in + $out,
            ];
        }

        $recentChats = WhatsAppChat::query()
            ->whereIn('whatsapp_device_id', $deviceIds)
            ->whereNull('archived_at')
            ->whereNotNull('last_message_at')
            ->with('device:id,user_id,gowa_device_id,name,status')
            ->orderByDesc('last_message_at')
            ->limit(10)
            ->get()
            ->map(function (WhatsAppChat $chat): array {
                $contact = $this->contactLookup->resolveForChat($chat);

                return [
                    'id' => $chat->id,
                    'jid' => $chat->jid,
                    'name' => $contact?->name ?? $chat->name,
                    'avatar_url' => $contact?->avatar_url !== null
                        ? S3Url::sign($contact->avatar_url)
                        : ($chat->device !== null && $chat->device->isConnected()
                            ? route('app.whatsapp.avatar', ['device' => $chat->device->gowa_device_id, 'jid' => $chat->jid])
                            : null),
                    'contact_status' => $contact?->status !== null ? (new ContactStatusResource($contact->status))->resolve() : null,
                    'is_group' => (bool) $chat->is_group,
                    'unread_count' => (int) $chat->unread_count,
                    'last_message_preview' => $chat->last_message_preview,
                    'last_message_at' => $chat->last_message_at?->toIso8601String(),
                    'device_name' => $chat->device?->name ?? '',
                    'href' => $chat->device === null ? '/app/whatsapp' : route('app.whatsapp.chat', [
                        'device' => $chat->device->gowa_device_id,
                        'chat' => $chat->jid,
                    ]),
                ];
            })
            ->all();

        $deviceItems = $devices->map(fn (WhatsAppDevice $device): array => [
            'id' => $device->id,
            'gowa_device_id' => $device->gowa_device_id,
            'name' => $device->name,
            'avatar_url' => S3Url::sign($device->avatar_url),
            'phone_number' => $device->phone_number,
            'status' => $device->status->value,
            'status_label' => $device->status->label(),
            'chats_count' => (int) ($device->chats_count ?? 0),
            'unread_count' => (int) ($device->unread_count ?? 0),
            'href' => route('app.whatsapp.device', $device->gowa_device_id),
        ])->all();

        return Inertia::render('Dashboard/Index', [
            'stats' => [
                'devices_total' => $devices->count(),
                'devices_connected' => $connectedDevices,
                'chats_total' => $totalChats,
                'unread_total' => $unreadTotal,
                'contacts_total' => $totalContacts,
                'organizations_total' => $totalOrganizations,
                'templates_total' => $totalTemplates,
                'messages_7d_incoming' => $incoming7d,
                'messages_7d_outgoing' => $outgoing7d,
            ],
            'activity' => $activity,
            'statusDistribution' => $statusDistribution,
            'recentChats' => $recentChats,
            'devices' => $deviceItems,
        ]);
    }
}
