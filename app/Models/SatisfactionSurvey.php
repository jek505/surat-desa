<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatisfactionSurvey extends Model
{
    public const UPDATED_AT = null;

    /** Label tiap nilai bintang. */
    public const LABELS = [
        1 => 'Sangat tidak puas',
        2 => 'Tidak puas',
        3 => 'Cukup',
        4 => 'Puas',
        5 => 'Sangat puas',
    ];

    protected $fillable = ['letter_request_id', 'letter_type_id', 'user_id', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'created_at' => 'datetime'];
    }

    public function letterRequest(): BelongsTo
    {
        return $this->belongsTo(LetterRequest::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }
}
