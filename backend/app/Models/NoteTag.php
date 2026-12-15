<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoteTag extends Model
{
    use HasFactory;

    protected $fillable = ['note_id', 'name'];

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }
}
