<?php

namespace App\Services;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pemulihan akun lewat petugas: verifikasi 6 digit terakhir NIK yang disebutkan warga,
 * kata sandi sementara 24 jam, dan ganti nomor WhatsApp. Semua percobaan tercatat.
 */
class AccountRecovery
{
    public const MAX_ATTEMPTS = 3;

    public const LOCK_SECONDS = 1800;

    public const TEMP_HOURS = 24;

    /** Cocokkan 6 digit terakhir NIK. Gagal 3 kali = dikunci 30 menit untuk akun itu. */
    public function verifyNik(User $staff, User $citizen, string $lastSix): void
    {
        $key = 'verifikasi-nik:'.$citizen->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'nik_last6' => 'Verifikasi dikunci karena terlalu banyak percobaan. Coba lagi dalam '
                    .ceil(RateLimiter::availableIn($key) / 60).' menit.',
            ]);
        }

        $expected = substr((string) $citizen->nik, -6);
        if (strlen($expected) !== 6 || ! hash_equals($expected, preg_replace('/\D/', '', $lastSix))) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            $left = max(0, self::MAX_ATTEMPTS - RateLimiter::attempts($key));
            ActivityLogger::log('account.verify_failed', "Verifikasi NIK akun {$citizen->name} tidak cocok", $citizen);

            throw ValidationException::withMessages([
                'nik_last6' => "6 digit NIK tidak cocok. Sisa {$left} percobaan. Percobaan ini tercatat di log.",
            ]);
        }

        RateLimiter::clear($key);
    }

    /** Buat kata sandi sementara 24 jam dan putus semua sesi akun itu. */
    public function issueTemporaryPassword(User $user): string
    {
        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);

        $user->forceFill([
            'password' => $temporary,
            'must_change_password' => true,
            'temporary_password_expires_at' => now()->addHours(self::TEMP_HOURS),
            'remember_token' => Str::random(60),
        ])->save();

        $this->endSessions($user);

        return $temporary;
    }

    public function changePhone(User $user, string $phone): string
    {
        $old = $user->phone;
        $user->forceFill(['phone' => Phone::normalize($phone), 'remember_token' => Str::random(60)])->save();

        return $old;
    }

    /** Sesi tersimpan di database (SESSION_DRIVER=database): hapus semua sesi akun ini. */
    public function endSessions(User $user, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
                ->delete();
        }
    }

    /** Nomor WA ditampilkan tersamar di log: 0812****7890. */
    public static function maskPhone(string $phone): string
    {
        $display = Phone::display($phone);

        return substr($display, 0, 4).str_repeat('*', max(strlen($display) - 8, 0)).substr($display, -4);
    }
}
