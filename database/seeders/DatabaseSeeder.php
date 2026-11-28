<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Signatory;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(['phone' => '6281200000001'], [
            'name' => 'Admin Desa',
            'role' => Role::Admin,
            'status' => AccountStatus::Active,
            'password' => 'password',
            'must_change_password' => true,
            'activated_at' => now(),
        ]);

        Signatory::query()->firstOrCreate(['title' => 'Kepala Desa'], ['name' => 'Nama Kepala Desa']);
        Signatory::query()->firstOrCreate(['title' => 'Sekretaris Desa'], ['name' => 'Nama Sekretaris Desa']);

        $this->call(LetterTypeSeeder::class);
    }
}
