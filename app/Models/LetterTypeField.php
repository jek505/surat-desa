<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterTypeField extends Model
{
    public const TYPES = ['text' => 'Teks singkat', 'textarea' => 'Teks panjang', 'date' => 'Tanggal', 'number' => 'Angka'];

    protected $fillable = ['letter_type_id', 'key', 'label', 'type', 'is_required', 'sort'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }
}
