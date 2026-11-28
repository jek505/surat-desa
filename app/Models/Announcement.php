<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'is_active', 'ends_on', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'ends_on' => 'date'];
    }

    public function scopeVisible($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->latest();
    }
}
