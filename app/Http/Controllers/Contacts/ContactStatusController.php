<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\ContactStatus;
use App\Services\Contacts\ContactService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ContactStatusController extends Controller
{
    public function __construct(private readonly ContactService $service) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request, $request->user()->id);

        $status = $this->service->createStatus($request->user(), $validated['name'], $validated['color']);

        return response()->json([
            'status' => (new ContactStatusResource($status))->resolve(),
        ], 201);
    }

    public function update(Request $request, ContactStatus $status): JsonResponse
    {
        $validated = $this->validatePayload($request, $request->user()->id, $status->id);

        $status = $this->service->updateStatus($status, $validated['name'], $validated['color']);

        return response()->json([
            'status' => (new ContactStatusResource($status))->resolve(),
        ]);
    }

    /**
     * @return array{name: string, color: string}
     */
    private function validatePayload(Request $request, int $userId, ?int $ignoreId = null): array
    {
        $uniqueName = Rule::unique(ContactStatus::class, 'name')->where('user_id', $userId);

        if ($ignoreId !== null) {
            $uniqueName->ignore($ignoreId);
        }

        /** @var array{name: string, color: string} */
        return $request->validate([
            'name' => ['required', 'string', 'max:40', $uniqueName],
            'color' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! ContactStatus::isValidColor($value)) {
                        $fail('Warna status harus berupa pilihan palet yang valid atau kode hex (#RRGGBB).');
                    }
                },
            ],
        ]);
    }

    public function destroy(ContactStatus $status): Response
    {
        $status->delete();

        return response()->noContent();
    }
}
