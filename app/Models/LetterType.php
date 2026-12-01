<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    protected $fillable = [
        'code', 'name', 'classification_code', 'description', 'estimated_days',
        'needs_attachments', 'signatory_id', 'second_signatory_id', 'current_version_id', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'needs_attachments' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->whereNotNull('current_version_id')->orderBy('sort')->orderBy('name');
    }

    public function signatory(): BelongsTo
    {
        return $this->belongsTo(Signatory::class);
    }

    public function secondSignatory(): BelongsTo
    {
        return $this->belongsTo(Signatory::class, 'second_signatory_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(LetterTypeVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LetterTypeVersion::class)->orderByDesc('version');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(LetterTypeField::class)->orderBy('sort');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(LetterTypeRequirement::class)->orderBy('sort');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }
}
