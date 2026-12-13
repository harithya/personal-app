<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\WhatsAppChat;
use App\Repositories\WhatsApp\DeviceRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatStartController extends Controller
{
    public function __construct(private readonly DeviceRepository $devices) {}

    public function __invoke(Request $request, string $device): JsonResponse
    {
        $validated = $request->validate([
            'contact_id' => ['required', 'integer'],
        ]);

        $user = $request->user();
        $deviceModel = $this->devices->findForUser($user, $device);
        abort_if($deviceModel === null, 404);

        $contact = Contact::query()
            ->where('user_id', $user->id)
            ->whereKey($validated['contact_id'])
            ->whereNotNull('phone_normalized')
            ->firstOrFail();

        $jid = $contact->phone_normalized.'@s.whatsapp.net';

        $chat = WhatsAppChat::query()->firstOrCreate(
            [
                'whatsapp_device_id' => $deviceModel->id,
                'jid' => $jid,
            ],
            [
                'name' => $contact->name,
                'is_group' => false,
                'unread_count' => 0,
            ],
        );

        return response()->json([
            'href' => route('app.whatsapp.chat', [
                'device' => $deviceModel->gowa_device_id,
                'chat' => $chat->jid,
            ]),
        ]);
    }
}
