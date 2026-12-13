<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactOrganizationResource;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Http\Resources\WhatsApp\ChatContactResource;
use App\Http\Resources\WhatsApp\GroupParticipantResource;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Repositories\Contacts\ContactRepository;
use App\Services\Contacts\ContactService;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatInfoController extends Controller
{
    public function __construct(
        private readonly ChatService $chats,
        private readonly MessageService $messages,
        private readonly ContactService $contactService,
        private readonly ContactRepository $contactRepository,
    ) {}

    public function __invoke(Request $request, string $device, string $chat): JsonResponse
    {
        $user = $request->user();
        $chatModel = $this->chats->resolveChat($user, $device, $chat);
        $shared = $this->messages->sharedMedia($chatModel);

        return response()->json([
            'contact' => (new ChatContactResource($chatModel))->resolve(),
            'media' => MessageResource::collection($shared['media'])->resolve(),
            'documents' => MessageResource::collection($shared['documents'])->resolve(),
            'participants' => GroupParticipantResource::collection(
                $this->chats->groupParticipants($chatModel),
            )->resolve(),
            'statuses' => ContactStatusResource::collection($this->contactService->statuses($user))->resolve(),
            'organizations' => ContactOrganizationResource::collection($this->contactRepository->organizationsForUser($user))->resolve(),
        ]);
    }
}
