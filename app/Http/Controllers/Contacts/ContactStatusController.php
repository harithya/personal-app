<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\ContactStatus;
use App\Services\Contacts\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ContactStatusController extends Controller
{
    public function __construct(private readonly ContactService $service) {}

    public function store(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique(ContactStatus::class, 'name')->where('user_id', $userId)],
            'color' => ['required', 'string', Rule::in(['slate', 'blue', 'green', 'amber', 'purple', 'rose'])],
        ]);

        $status = $this->service->createStatus($request->user(), $validated['name'], $validated['color']);

        return response()->json([
            'status' => (new ContactStatusResource($status))->resolve(),
        ], 201);
    }

    public function update(Request $request, ContactStatus $status): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique(ContactStatus::class, 'name')->where('user_id', $userId)->ignore($status->id)],
            'color' => ['required', 'string', Rule::in(['slate', 'blue', 'green', 'amber', 'purple', 'rose'])],
        ]);

        $status = $this->service->updateStatus($status, $validated['name'], $validated['color']);

        return response()->json([
            'status' => (new ContactStatusResource($status))->resolve(),
        ]);
    }

    public function destroy(ContactStatus $status): Response
    {
        $status->delete();

        return response()->noContent();
    }
}
