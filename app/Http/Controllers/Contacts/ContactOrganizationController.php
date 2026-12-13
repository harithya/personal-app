<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactOrganizationResource;
use App\Models\ContactOrganization;
use App\Services\Contacts\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ContactOrganizationController extends Controller
{
    public function __construct(private readonly ContactService $service) {}

    public function store(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique(ContactOrganization::class, 'name')->where('user_id', $userId)],
        ]);

        $organization = $this->service->createOrganization($request->user(), $validated['name']);

        return response()->json([
            'organization' => (new ContactOrganizationResource($organization))->resolve(),
        ], 201);
    }

    public function update(Request $request, ContactOrganization $organization): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique(ContactOrganization::class, 'name')->where('user_id', $userId)->ignore($organization->id)],
        ]);

        $organization = $this->service->updateOrganization($organization, $validated['name']);

        return response()->json([
            'organization' => (new ContactOrganizationResource($organization))->resolve(),
        ]);
    }

    public function destroy(ContactOrganization $organization): Response
    {
        $organization->delete();

        return response()->noContent();
    }
}
