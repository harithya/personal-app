<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use App\Support\S3Url;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->string('q'));

        if (mb_strlen($query) < 2) {
            return response()->json([
                'contacts' => [],
                'chats' => [],
                'messages' => [],
            ]);
        }

        $user = $request->user();
        $like = '%'.$query.'%';
        $fullTextQuery = $this->resolveFullTextQuery($query);

        $contacts = Contact::query()
            ->where('user_id', $user->id)
            ->where(function ($builder) use ($like, $fullTextQuery): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereHas('timelineNotes', fn (Builder $q) => $this->applyBodySearch($q, $like, $fullTextQuery));
            })
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'phone', 'avatar_url'])
            ->map(fn (Contact $contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'phone' => $contact->phone,
                'avatar_url' => S3Url::sign($contact->avatar_url),
                'href' => route('app.contacts', ['contact' => $contact->id]),
            ])
            ->all();

        $deviceIds = $user->whatsappDevices()->pluck('id');

        $chats = $deviceIds->isEmpty()
            ? []
            : WhatsAppChat::query()
                ->whereIn('whatsapp_device_id', $deviceIds)
                ->whereNull('archived_at')
                ->where(function ($builder) use ($like): void {
                    $builder->where('name', 'like', $like)
                        ->orWhere('jid', 'like', $like);
                })
                ->with('device:id,gowa_device_id,name,status')
                ->orderByDesc('last_message_at')
                ->limit(5)
                ->get(['id', 'whatsapp_device_id', 'jid', 'name', 'is_group'])
                ->filter(fn (WhatsAppChat $chat): bool => $chat->device !== null)
                ->map(fn (WhatsAppChat $chat): array => [
                    'id' => $chat->id,
                    'name' => $chat->name ?: $chat->jid,
                    'device_name' => $chat->device->name,
                    'is_group' => (bool) $chat->is_group,
                    'avatar_url' => $chat->device->isConnected()
                        ? route('app.whatsapp.avatar', [
                            'device' => $chat->device->gowa_device_id,
                            'jid' => $chat->jid,
                        ])
                        : null,
                    'href' => route('app.whatsapp.chat', [
                        'device' => $chat->device->gowa_device_id,
                        'chat' => $chat->jid,
                    ]),
                ])
                ->values()
                ->all();

        $messages = $deviceIds->isEmpty()
            ? []
            : WhatsAppMessage::query()
                ->whereHas('chat', fn ($q) => $q->whereIn('whatsapp_device_id', $deviceIds)->whereNull('archived_at'))
                ->tap(fn (Builder $q) => $this->applyBodySearch($q, $like, $fullTextQuery))
                ->with('chat.device:id,gowa_device_id,name')
                ->orderByDesc('sent_at')
                ->limit(5)
                ->get(['id', 'whatsapp_chat_id', 'body', 'sent_at'])
                ->filter(fn (WhatsAppMessage $message): bool => $message->chat?->device !== null)
                ->map(fn (WhatsAppMessage $message): array => [
                    'id' => $message->id,
                    'chat_name' => $message->chat->name ?: $message->chat->jid,
                    'device_name' => $message->chat->device->name,
                    'body' => str($message->body ?? '')->limit(80)->toString(),
                    'href' => route('app.whatsapp.chat', [
                        'device' => $message->chat->device->gowa_device_id,
                        'chat' => $message->chat->jid,
                    ]),
                ])
                ->values()
                ->all();

        return response()->json([
            'contacts' => $contacts,
            'chats' => $chats,
            'messages' => $messages,
        ]);
    }

    private function applyBodySearch(Builder $query, string $like, ?string $fullTextQuery): void
    {
        if ($fullTextQuery === null) {
            $query->where('body', 'like', $like);

            return;
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            $query->whereFullText('body', $fullTextQuery);

            return;
        }

        $query->whereFullText('body', $fullTextQuery, ['mode' => 'boolean']);
    }

    private function resolveFullTextQuery(string $query): ?string
    {
        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            return null;
        }

        $tokens = preg_split('/\s+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY);

        if ($tokens === false || $tokens === []) {
            return null;
        }

        foreach ($tokens as $token) {
            if (mb_strlen($token) < 3 || preg_match('/^[\p{L}\p{N}_]+$/u', $token) !== 1) {
                return null;
            }
        }

        if ($driver === 'pgsql') {
            return implode(' ', $tokens);
        }

        return implode(' ', array_map(fn (string $token): string => '+'.$token.'*', $tokens));
    }
}
