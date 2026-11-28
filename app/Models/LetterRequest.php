<?php

namespace App\Models;

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Support\Nik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LetterRequest extends Model
{
    protected $fillable = [
        'code', 'user_id', 'letter_type_id', 'letter_type_version_id', 'relationship', 'subject_name',
        'data', 'notes', 'status', 'revision_note', 'rejection_reason', 'expires_at', 'created_by',
        'approved_by', 'approved_at', 'completed_at', 'data_purged_at',
    ];

    protected $hidden = ['data'];

    protected function casts(): array
    {
        return [
            'data' => 'encrypted:array',
            'status' => RequestStatus::class,
            'relationship' => Relationship::class,
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
            'data_purged_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(LetterTypeVersion::class, 'letter_type_version_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RequestAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RequestStatusHistory::class)->orderBy('id');
    }

    public function letter(): HasOne
    {
        return $this->hasOne(Letter::class);
    }

    public function isOffline(): bool
    {
        return $this->user_id === null;
    }

    public function value(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function maskedNik(): string
    {
        return Nik::mask($this->value('nik'));
    }

    public function isPurged(): bool
    {
        return $this->data_purged_at !== null;
    }

    public static function generateCode(): string
    {
        do {
            $code = 'SD-'.now()->format('ymd').'-'.strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }
}
