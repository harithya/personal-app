<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ContactNoteController extends Controller
{
    public function store(Request $request, Contact $contact): JsonResponse
    {
        abort_unless($contact->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        /** @var ContactNote $note */
        $note = $contact->timelineNotes()->create([
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        return response()->json([
            'note' => [
                'id' => $note->id,
                'body' => $note->body,
                'created_at' => $note->created_at->toIso8601String(),
            ],
        ], 201);
    }

    public function update(Request $request, Contact $contact, ContactNote $note): JsonResponse
    {
        abort_unless($contact->user_id === $request->user()->id && $note->contact_id === $contact->id, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $note->update([
            'body' => trim($validated['body']),
        ]);

        return response()->json([
            'note' => [
                'id' => $note->id,
                'body' => $note->body,
                'created_at' => $note->created_at->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Request $request, Contact $contact, ContactNote $note): Response
    {
        abort_unless($contact->user_id === $request->user()->id && $note->contact_id === $contact->id, 403);

        $note->delete();

        return response()->noContent();
    }
}
