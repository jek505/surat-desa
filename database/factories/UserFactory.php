<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\Relationship;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => Role::Warga,
            'phone' => '628'.fake()->unique()->numerify('##########'),
            'nik' => fake()->unique()->numerify('120801##########'),
            'status' => AccountStatus::Active,
            'password' => static::$password ??= Hash::make('password'),
            'privacy_accepted_at' => now(),
            'activated_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->role === Role::Warga) {
                $user->savedPersons()->create([
                    'relationship' => Relationship::Self,
                    'name' => $user->name,
                    'nik' => $user->nik,
                ]);
            }
        });
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => AccountStatus::Pending, 'activated_at' => null]);
    }

    public function role(Role $role): static
    {
        return $this->state(fn () => ['role' => $role, 'nik' => null]);
    }

    public function admin(): static
    {
        return $this->role(Role::Admin);
    }

    public function operator(): static
    {
        return $this->role(Role::Operator);
    }

    public function kades(): static
    {
        return $this->role(Role::Kades);
    }
}
