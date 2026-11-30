<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsApp\BulkDestroyTemplateRequest;
use App\Http\Requests\WhatsApp\StoreTemplateRequest;
use App\Http\Requests\WhatsApp\UpdateTemplateRequest;
use App\Http\Resources\WhatsApp\MessageTemplateResource;
use App\Models\WhatsAppMessageTemplate;
use App\Services\WhatsApp\TemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TemplateController extends Controller
{
    public function __construct(private readonly TemplateService $templates) {}

    public function index(Request $request): InertiaResponse
    {
        $search = (string) $request->string('search')->trim();
        $search = $search === '' ? null : $search;

        $perPage = $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $templates = $this->templates->paginate($request->user(), $search, $perPage)->through(
            fn (WhatsAppMessageTemplate $template): array => (new MessageTemplateResource($template))->resolve(),
        );

        return Inertia::render('Templates/Index', [
            'templates' => $templates,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreTemplateRequest $request): JsonResponse
    {
        /** @var array{name: string, shortcut: string, body: string, is_active?: bool} $data */
        $data = $request->validated();

        $template = $this->templates->create($request->user(), $data);

        return (new MessageTemplateResource($template))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateTemplateRequest $request, WhatsAppMessageTemplate $template): JsonResponse
    {
        /** @var array{name: string, shortcut: string, body: string, is_active?: bool} $data */
        $data = $request->validated();

        $template = $this->templates->update($template, $data);

        return (new MessageTemplateResource($template))->response();
    }

    public function destroy(WhatsAppMessageTemplate $template): Response
    {
        $this->templates->delete($template);

        return response()->noContent();
    }

    public function bulkDestroy(BulkDestroyTemplateRequest $request): Response
    {
        /** @var array<int, int> $ids */
        $ids = $request->validated('ids');

        $this->templates->deleteMany($request->user(), $ids);

        return response()->noContent();
    }
}
