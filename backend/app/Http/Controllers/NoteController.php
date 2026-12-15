<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notes = $request->user()->notes()->with('tags')->latest()->get();

        return response()->json(['data' => $notes], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
        ]);

        $note = $request->user()->notes()->create($data);

        Log::info('Note created', [
            'actor' => 'user:'.$request->user()->id,
            'action' => 'note.store',
            'reason' => 'Catatan baru berhasil disimpan ke database',
            'note_id' => $note->id,
        ]);

        return response()->json(['message' => 'Catatan dibuat', 'data' => $note], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $note = $request->user()->notes()->with('tags')->findOrFail($id);

        return response()->json(['data' => $note], 200);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $note = $request->user()->notes()->with('tags')->findOrFail($id);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
        ]);

        $note->update($data);

        Log::info('Note updated', [
            'actor' => 'user:'.$request->user()->id,
            'action' => 'note.update',
            'reason' => 'Catatan berhasil diperbarui di database',
            'note_id' => $note->id,
        ]);

        return response()->json(['message' => 'Catatan diperbarui', 'data' => $note], 200);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $note = $request->user()->notes()->findOrFail($id);
        $noteId = $note->id;
        $note->delete();

        Log::info('Note deleted', [
            'actor' => 'user:'.$request->user()->id,
            'action' => 'note.destroy',
            'reason' => 'Catatan berhasil dihapus dari database',
            'note_id' => $noteId,
        ]);

        return response()->json(['message' => 'Catatan dihapus'], 200);
    }
}
