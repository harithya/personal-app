<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsApp\StoreLabelRequest;
use App\Http\Requests\WhatsApp\UpdateLabelRequest;
use App\Http\Resources\WhatsApp\LabelResource;
use App\Models\WhatsAppLabel;
use App\Services\WhatsApp\LabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class LabelController extends Controller
{
    public function __construct(private readonly LabelService $labels) {}

    public function store(StoreLabelRequest $request): JsonResponse
    {
        /** @var array{name: string, color: string} $data */
        $data = $request->validated();

        $label = $this->labels->create($request->user(), $data);

        return (new LabelResource($label))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateLabelRequest $request, WhatsAppLabel $label): JsonResponse
    {
        /** @var array{name: string, color: string} $data */
        $data = $request->validated();

        $label = $this->labels->update($label, $data);

        return (new LabelResource($label))->response();
    }

    public function destroy(WhatsAppLabel $label): Response
    {
        $this->labels->delete($label);

        return response()->noContent();
    }
}
