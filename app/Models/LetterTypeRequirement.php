<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterTypeRequirement extends Model
{
    protected $fillable = ['letter_type_id', 'name', 'is_required', 'sort'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }
}
