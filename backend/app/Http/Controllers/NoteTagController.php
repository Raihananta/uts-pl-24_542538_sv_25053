<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class NoteTagController extends Controller
{
    private const MAX_TAGS_PER_NOTE = 3;

    public function store(Request $request, string $note): JsonResponse
    {
        $noteModel = Note::findOrFail($note);

        if ($noteModel->user_id !== $request->user()->id) {
            Log::warning('Unauthorized note tag creation attempt', [
                'actor' => 'user:'.$request->user()->id,
                'action' => 'note_tag.store',
                'reason' => 'Pengguna mencoba menambahkan tag pada catatan milik pengguna lain',
                'note_id' => $noteModel->id,
            ]);

            return response()->json([
                'message' => 'Anda tidak memiliki akses ke catatan ini.',
            ], 403);
        }

        $rawName = $request->input('name');
        $normalizedName = is_string($rawName) ? mb_strtolower(trim($rawName)) : $rawName;

        $validated = Validator::make(
            ['name' => $normalizedName],
            ['name' => ['required', 'string', 'min:1', 'max:30']]
        )->validate();

        if ($noteModel->tags()->count() >= self::MAX_TAGS_PER_NOTE) {
            throw ValidationException::withMessages([
                'name' => ['Setiap catatan maksimal memiliki 3 tag.'],
            ]);
        }

        if ($noteModel->tags()->where('name', $validated['name'])->exists()) {
            throw ValidationException::withMessages([
                'name' => ['Tag sudah ada pada catatan ini.'],
            ]);
        }

        $tag = $noteModel->tags()->create([
            'name' => $validated['name'],
        ]);

        Log::info('Note tag created', [
            'actor' => 'user:'.$request->user()->id,
            'action' => 'note_tag.store',
            'reason' => 'Tag baru berhasil ditambahkan ke catatan',
            'note_id' => $noteModel->id,
            'tag_id' => $tag->id,
        ]);

        return response()->json([
            'message' => 'Tag ditambahkan',
            'data' => $tag,
        ], 201);
    }

    public function destroy(Request $request, string $note, string $tag): Response|JsonResponse
    {
        $noteModel = Note::findOrFail($note);

        if ($noteModel->user_id !== $request->user()->id) {
            Log::warning('Unauthorized note tag deletion attempt', [
                'actor' => 'user:'.$request->user()->id,
                'action' => 'note_tag.destroy',
                'reason' => 'Pengguna mencoba menghapus tag pada catatan milik pengguna lain',
                'note_id' => $noteModel->id,
            ]);

            return response()->json([
                'message' => 'Anda tidak memiliki akses ke catatan ini.',
            ], 403);
        }

        $tagModel = $noteModel->tags()->findOrFail($tag);
        $tagId = $tagModel->id;
        $tagModel->delete();

        Log::info('Note tag deleted', [
            'actor' => 'user:'.$request->user()->id,
            'action' => 'note_tag.destroy',
            'reason' => 'Tag berhasil dihapus dari catatan',
            'note_id' => $noteModel->id,
            'tag_id' => $tagId,
        ]);

        return response()->noContent();
    }
}
