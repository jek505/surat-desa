<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Signatory extends Model
{
    protected $fillable = ['name', 'title', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function letterTypes(): HasMany
    {
        return $this->hasMany(LetterType::class);
    }
}
