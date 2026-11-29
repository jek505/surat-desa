<?php

use App\Enums\Relationship;
use App\Models\LetterType;
use App\Models\User;
use App\Services\DocumentRenderer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(DatabaseSeeder::class);
    })
    ->in('Feature');

/** Data form pengajuan yang valid. */
function personData(array $overrides = []): array
{
    return array_merge([
        'relationship' => Relationship::Self->value,
        'name' => 'Budi Santoso',
        'nik' => '1208010101900001',
        'birth_place' => 'Simalungun',
        'birth_date' => '1990-01-01',
        'gender' => 'Laki-laki',
        'religion' => 'Islam',
        'occupation' => 'Petani',
        'marital_status' => 'Kawin',
        'nationality' => 'WNI',
        'address' => 'Dusun I, RT 001/RW 002',
        'purpose' => 'Persyaratan melamar kerja',
    ], $overrides);
}

function letterType(string $code = 'domisili'): LetterType
{
    return LetterType::query()->where('code', $code)->firstOrFail();
}

function warga(): User
{
    return User::factory()->create();
}

/** Alasan lewati test yang membutuhkan LibreOffice (pratinjau, PDF). */
function tanpaLibreOffice(): bool
{
    return ! DocumentRenderer::isAvailable();
}

const ALASAN_LIBREOFFICE = 'LibreOffice belum terpasang; isi LIBREOFFICE_PATH di .env (lihat php artisan suratdesa:cek-libreoffice).';
