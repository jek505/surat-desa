<?php

namespace App\Models;

use App\Enums\Relationship;
use App\Support\Nik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedPerson extends Model
{
    protected $table = 'saved_persons';

    protected $fillable = [
        'user_id', 'relationship', 'name', 'nik', 'birth_place', 'birth_date', 'gender',
        'religion', 'occupation', 'marital_status', 'nationality', 'address',
    ];

    protected $hidden = ['nik'];

    /** Kolom data diri yang dipakai di form pengajuan. */
    public const PERSON_FIELDS = [
        'name', 'nik', 'birth_place', 'birth_date', 'gender', 'religion',
        'occupation', 'marital_status', 'nationality', 'address',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'consent_at' => 'datetime',
            'birth_date' => 'date',
            'relationship' => Relationship::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function maskedNik(): string
    {
        return Nik::mask($this->nik);
    }

    /** Data untuk mengisi form pengajuan. */
    public function toPersonData(): array
    {
        return [
            'name' => $this->name,
            'nik' => $this->nik,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'gender' => $this->gender,
            'religion' => $this->religion,
            'occupation' => $this->occupation,
            'marital_status' => $this->marital_status,
            'nationality' => $this->nationality,
            'address' => $this->address,
        ];
    }

    public function isComplete(): bool
    {
        return collect(['birth_place', 'birth_date', 'gender', 'religion', 'occupation', 'marital_status', 'address'])
            ->every(fn ($f) => filled($this->{$f}));
    }
}
