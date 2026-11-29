<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\Relationship;
use App\Enums\Role;
use App\Models\User;
use App\Services\AccountRecovery;
use App\Services\ActivityLogger;
use App\Support\Nik;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', function ($attr, $value, $fail) {
                if (User::query()->where('nik_hash', Nik::hash($value))->exists()) {
                    $fail('NIK ini sudah terdaftar. Hubungi kantor desa bila Anda belum pernah mendaftar.');
                }
            }],
            'phone' => ['required', Phone::RULE, 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'privacy' => ['accepted'],
        ], [
            'phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar.',
            'privacy.accepted' => 'Anda harus menyetujui kebijakan privasi.',
        ], ['name' => 'nama', 'phone' => 'nomor WhatsApp', 'password' => 'kata sandi']);

        $user = DB::transaction(function () use ($validated) {
            $user = User::query()->create([
                'name' => $validated['name'],
                'nik' => $validated['nik'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => Role::Warga,
                'status' => AccountStatus::Pending,
                'privacy_accepted_at' => now(),
            ]);

            $user->savedPersons()->create([
                'relationship' => Relationship::Self,
                'name' => $validated['name'],
                'nik' => $validated['nik'],
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLogger::log('account.registered', "Warga {$user->name} mendaftar", $user);

        return redirect()->route('citizen.dashboard')
            ->with('success', 'Pendaftaran berhasil. Akun Anda akan diaktifkan oleh petugas desa.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['phone' => 'nomor WhatsApp', 'password' => 'kata sandi']);

        $phone = Phone::normalize($request->input('phone'));
        $key = 'login:'.Str::lower($phone).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'phone' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        if (! Auth::attempt(['phone' => $phone, 'password' => $request->input('password')], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp atau kata sandi salah.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $user = $request->user();
        if ($user->temporaryPasswordExpired()) {
            Auth::logout();
            throw ValidationException::withMessages([
                'phone' => 'Kata sandi sementara sudah tidak berlaku (lebih dari 24 jam). Minta petugas desa mereset ulang.',
            ]);
        }

        if ($user->status === AccountStatus::Rejected) {
            Auth::logout();
            $message = $user->isStaff()
                ? 'Akun ini sudah dinonaktifkan.'
                : 'Pendaftaran akun ini ditolak. Alasan: '.($user->rejection_reason ?: '-');
            throw ValidationException::withMessages(['phone' => $message]);
        }

        return redirect()->intended($user->isStaff() ? route('staff.dashboard') : route('citizen.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function editPassword(): View
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [], ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        $user = $request->user();
        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
            'temporary_password_expires_at' => null,
        ])->save();
        app(AccountRecovery::class)->endSessions($user, $request->session()->getId());
        ActivityLogger::log('account.password_changed', "{$user->name} mengganti kata sandi", $user);

        return redirect()->to($user->isStaff() ? route('staff.dashboard') : route('citizen.dashboard'))
            ->with('success', 'Kata sandi berhasil diganti.');
    }
}
