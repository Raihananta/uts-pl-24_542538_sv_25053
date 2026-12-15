<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\NoteTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NoteTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_tag_and_see_tags_in_notes_list(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => '  Kuliah  '])
            ->assertStatus(201)
            ->assertJsonPath('data.note_id', $note->id)
            ->assertJsonPath('data.name', 'kuliah');

        $this->assertDatabaseHas('note_tags', [
            'note_id' => $note->id,
            'name' => 'kuliah',
        ]);

        $this->getJson('/api/notes')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.0.tags')
            ->assertJsonPath('data.0.tags.0.name', 'kuliah');
    }

    public function test_user_can_delete_tag_and_reclaim_tag_slot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $note = Note::factory()->create(['user_id' => $user->id]);

        $tag1 = NoteTag::create(['note_id' => $note->id, 'name' => 'kuliah']);
        NoteTag::create(['note_id' => $note->id, 'name' => 'penting']);
        NoteTag::create(['note_id' => $note->id, 'name' => 'tugas']);

        $this->deleteJson("/api/notes/{$note->id}/tags/{$tag1->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('note_tags', ['id' => $tag1->id]);

        // Setelah 1 tag dihapus, slot tersedia kembali (total menjadi 3)
        $this->postJson("/api/notes/{$note->id}/tags", ['name' => 'baru'])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'baru');
    }

    public function test_adding_fourth_tag_to_same_note_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $note = Note::factory()->create(['user_id' => $user->id]);

        NoteTag::create(['note_id' => $note->id, 'name' => 'tag1']);
        NoteTag::create(['note_id' => $note->id, 'name' => 'tag2']);
        NoteTag::create(['note_id' => $note->id, 'name' => 'tag3']);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => 'tag4'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->assertDatabaseCount('note_tags', 3);
    }

    public function test_adding_duplicate_tag_to_same_note_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $note = Note::factory()->create(['user_id' => $user->id]);

        NoteTag::create(['note_id' => $note->id, 'name' => 'kuliah']);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => 'Kuliah'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->assertDatabaseCount('note_tags', 1);
    }

    public function test_adding_invalid_tag_name_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => str_repeat('a', 31)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_adding_or_deleting_tag_on_another_users_note_returns_403(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $owner->id]);
        $tag = NoteTag::create(['note_id' => $note->id, 'name' => 'pribadi']);

        Sanctum::actingAs($otherUser);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => 'hack'])
            ->assertStatus(403);

        $this->deleteJson("/api/notes/{$note->id}/tags/{$tag->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('note_tags', ['id' => $tag->id]);
    }

    public function test_unauthenticated_user_cannot_manage_note_tags(): void
    {
        $owner = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $owner->id]);
        $tag = NoteTag::create(['note_id' => $note->id, 'name' => 'kuliah']);

        $this->postJson("/api/notes/{$note->id}/tags", ['name' => 'baru'])
            ->assertStatus(401);

        $this->deleteJson("/api/notes/{$note->id}/tags/{$tag->id}")
            ->assertStatus(401);
    }

    public function test_missing_note_or_mismatched_tag_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $noteA = Note::factory()->create(['user_id' => $user->id]);
        $noteB = Note::factory()->create(['user_id' => $user->id]);
        $tagOnB = NoteTag::create(['note_id' => $noteB->id, 'name' => 'lain']);

        $this->postJson('/api/notes/999999/tags', ['name' => 'tes'])
            ->assertStatus(404);

        $this->deleteJson("/api/notes/{$noteA->id}/tags/{$tagOnB->id}")
            ->assertStatus(404);
    }
}
