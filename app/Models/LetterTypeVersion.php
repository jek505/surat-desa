<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LetterTypeVersion extends Model
{
    protected $fillable = ['letter_type_id', 'version', 'file_path', 'original_name', 'placeholders', 'uploaded_by'];

    protected function casts(): array
    {
        return ['placeholders' => 'array'];
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function absolutePath(): string
    {
        return Storage::disk('local')->path($this->file_path);
    }
}
