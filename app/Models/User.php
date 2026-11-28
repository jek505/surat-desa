<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Support\Nik;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'role', 'phone', 'nik', 'nik_hash', 'status', 'rejection_reason',
        'activated_by', 'activated_at', 'must_change_password', 'privacy_accepted_at', 'password',
    ];

    protected $hidden = ['password', 'remember_token', 'nik', 'nik_hash'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'nik' => 'encrypted',
            'role' => Role::class,
            'status' => AccountStatus::class,
            'activated_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('nik')) {
                $user->nik_hash = $user->nik ? Nik::hash($user->nik) : null;
            }
        });
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function maskedNik(): string
    {
        return Nik::mask($this->nik);
    }

    public function whatsappUrl(?string $text = null): string
    {
        return 'https://wa.me/'.$this->phone.($text ? '?text='.rawurlencode($text) : '');
    }

    public function savedPersons(): HasMany
    {
        return $this->hasMany(SavedPerson::class);
    }

    public function selfPerson(): HasOne
    {
        return $this->hasOne(SavedPerson::class)->where('relationship', 'self');
    }

    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }
}
