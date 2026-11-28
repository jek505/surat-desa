<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Nik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CitizenController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', AccountStatus::Pending->value);
        $search = trim((string) $request->query('q'));

        $users = User::query()->where('role', Role::Warga)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', '%'.ltrim($search, '0').'%');
                    if (preg_match('/^\d{16}$/', $search)) {
                        $q->orWhere('nik_hash', Nik::hash($search));
                    }
                });
            })
            ->withCount('letterRequests')
            ->latest()->paginate(20)->withQueryString();

        return view('staff.citizens.index', compact('users', 'status', 'search'));
    }

    public function show(User $user): View
    {
        abort_unless($user->role === Role::Warga, 404);
        $user->load(['savedPersons', 'letterRequests.letterType']);

        return view('staff.citizens.show', compact('user'));
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $user->update([
            'status' => AccountStatus::Active,
            'activated_by' => $request->user()->id,
            'activated_at' => now(),
            'rejection_reason' => null,
        ]);
        ActivityLogger::log('account.activated', "Akun {$user->name} diaktifkan", $user);

        return back()->with('success', "Akun {$user->name} diaktifkan.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'alasan']);
        $user->update(['status' => AccountStatus::Rejected, 'rejection_reason' => $data['reason']]);
        ActivityLogger::log('account.rejected', "Akun {$user->name} ditolak", $user, ['alasan' => $data['reason']]);

        return back()->with('success', "Pendaftaran {$user->name} ditolak.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);
        $user->update(['password' => $temporary, 'must_change_password' => true]);
        ActivityLogger::log('account.password_reset', "Kata sandi {$user->name} direset", $user);

        return back()->with('temporary_password', [
            'name' => $user->name,
            'password' => $temporary,
            'wa' => $user->whatsappUrl("Halo {$user->name}, kata sandi sementara akun layanan surat desa Anda: {$temporary}. Silakan masuk lalu ganti kata sandi."),
        ]);
    }

    public function revealNik(User $user): JsonResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        ActivityLogger::log('nik.viewed', "NIK akun {$user->name} dilihat", $user);

        return response()->json(['nik' => $user->nik]);
    }

    public function updateIdentity(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', function ($attr, $value, $fail) use ($user) {
                if (User::query()->where('nik_hash', Nik::hash($value))->whereKeyNot($user->id)->exists()) {
                    $fail('NIK ini sudah dipakai akun lain.');
                }
            }],
        ]);

        $user->update($data);
        $user->selfPerson?->update($data);
        ActivityLogger::log('account.identity_updated', "Nama/NIK akun {$user->name} dikoreksi", $user);

        return back()->with('success', 'Data akun diperbarui.');
    }
}
