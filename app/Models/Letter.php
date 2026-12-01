<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    protected $fillable = [
        'letter_request_id', 'letter_type_id', 'number', 'sequence', 'year', 'issued_on', 'subject_name',
        'signatory_name', 'signatory_title', 'second_signatory_name', 'second_signatory_title',
        'status', 'is_manual', 'printed_at', 'signed_at', 'signed_by',
        'handed_over_at', 'recipient_name', 'handed_over_by', 'cancelled_at', 'cancel_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'status' => LetterStatus::class,
            'is_manual' => 'boolean',
            'printed_at' => 'datetime',
            'signed_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function letterRequest(): BelongsTo
    {
        return $this->belongsTo(LetterRequest::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === LetterStatus::Cancelled;
    }
}
