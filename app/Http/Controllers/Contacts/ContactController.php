<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contacts\StoreContactRequest;
use App\Http\Requests\Contacts\UpdateContactRequest;
use App\Http\Resources\Contacts\ContactOrganizationResource;
use App\Http\Resources\Contacts\ContactResource;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\Contact;
use App\Models\WhatsAppDevice;
use App\Repositories\Contacts\ContactRepository;
use App\Services\Contacts\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function __construct(
        private readonly ContactRepository $repository,
        private readonly ContactService $service,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $statuses = $this->service->statuses($user);
        $organizations = $this->repository->organizationsForUser($user);
        $contacts = $this->repository->forUser($user);
        $chatLinks = $this->repository->chatLinksForUser($user);
        $avatarDeviceId = WhatsAppDevice::query()
            ->where('user_id', $user->id)
            ->where('status', 'connected')
            ->value('gowa_device_id');

        return Inertia::render('Contacts/Index', [
            'contacts' => $contacts->map(fn (Contact $contact): array => (new ContactResource($contact, $chatLinks, $avatarDeviceId))->resolve())->all(),
            'statuses' => ContactStatusResource::collection($statuses)->resolve(),
            'organizations' => ContactOrganizationResource::collection($organizations)->resolve(),
        ]);
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        $user = $request->user();
        $contact = $this->service->create($user, $request->validated());
        $chatLinks = $this->repository->chatLinksForUser($user);
        $avatarDeviceId = WhatsAppDevice::query()
            ->where('user_id', $user->id)
            ->where('status', 'connected')
            ->value('gowa_device_id');

        return response()->json([
            'contact' => (new ContactResource($contact, $chatLinks, $avatarDeviceId))->resolve(),
        ], 201);
    }

    public function update(UpdateContactRequest $request, Contact $contact): JsonResponse
    {
        $contact = $this->service->update($contact, $request->validated());
        $chatLinks = $this->repository->chatLinksForUser($request->user());
        $avatarDeviceId = WhatsAppDevice::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'connected')
            ->value('gowa_device_id');

        return response()->json([
            'contact' => (new ContactResource($contact, $chatLinks, $avatarDeviceId))->resolve(),
        ]);
    }

    public function destroy(Contact $contact): HttpResponse
    {
        $contact->delete();

        return response()->noContent();
    }

    public function bulkDestroy(Request $request): HttpResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $this->service->bulkDelete($request->user(), $validated['ids']);

        return response()->noContent();
    }
}
