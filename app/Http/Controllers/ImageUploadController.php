<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'max:5120'],
            'folder' => ['nullable', 'string', 'regex:/^[a-zA-Z0-9_-]+$/', 'max:50'],
        ]);

        $folder = $validated['folder'] ?? 'uploads';
        $path = $request->file('image')->store($folder, 's3');

        return response()->json([
            'url' => Storage::disk('s3')->temporaryUrl($path, now()->addDays(7)),
            'path' => $path,
        ], 201);
    }
}
