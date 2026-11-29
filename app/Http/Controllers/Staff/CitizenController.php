<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountRecovery;
use App\Services\ActivityLogger;
use App\Services\ProfilePhotoService;
use App\Support\Nik;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

        $counts = User::query()->where('role', Role::Warga)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('staff.citizens.index', compact('users', 'status', 'search', 'counts'));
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

    /** Reset kata sandi: hanya setelah warga menyebutkan 6 digit terakhir NIK-nya dengan benar. */
    public function resetPassword(Request $request, User $user, AccountRecovery $recovery): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $request->validate(['nik_last6' => ['required', 'digits:6']], [], ['nik_last6' => '6 digit terakhir NIK']);

        $recovery->verifyNik($request->user(), $user, $request->input('nik_last6'));
        $temporary = $recovery->issueTemporaryPassword($user);
        ActivityLogger::log('account.password_reset', "Kata sandi {$user->name} direset setelah verifikasi NIK", $user);

        return back()->with('temporary_password', [
            'name' => $user->name,
            'password' => $temporary,
            'wa' => $user->whatsappUrl("Halo {$user->name}, kata sandi sementara akun layanan surat desa Anda: {$temporary}. Berlaku 24 jam. Silakan masuk lalu buat kata sandi baru."),
        ]);
    }

    /** Ganti nomor WhatsApp untuk warga yang kehilangan nomor lama. */
    public function changePhone(Request $request, User $user, AccountRecovery $recovery): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $request->validate([
            'phone' => ['required', Phone::RULE, Rule::unique('users', 'phone')->ignore($user->id)],
            'nik_last6' => ['required', 'digits:6'],
            'reason' => ['required', 'string', 'max:255'],
        ], ['phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.', 'phone.unique' => 'Nomor ini sudah dipakai akun lain.'],
            ['phone' => 'nomor WhatsApp baru', 'nik_last6' => '6 digit terakhir NIK', 'reason' => 'alasan']);

        $recovery->verifyNik($request->user(), $user, $request->input('nik_last6'));
        $old = $recovery->changePhone($user, $request->input('phone'));
        $recovery->endSessions($user);
        ActivityLogger::log('account.phone_changed', "Nomor WA {$user->name} diganti petugas", $user, [
            'nomor_lama' => AccountRecovery::maskPhone($old),
            'alasan' => $request->input('reason'),
        ]);

        return back()->with('success', "Nomor WhatsApp {$user->name} diganti menjadi ".Phone::display($user->phone).'.');
    }

    public function photo(User $user): BinaryFileResponse
    {
        abort_unless($user->role === Role::Warga && $user->hasPhoto() && Storage::disk('local')->exists($user->photo_path), 404);

        return response()->file(Storage::disk('local')->path($user->photo_path), [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /** Hapus foto yang tidak pantas. */
    public function destroyPhoto(User $user, ProfilePhotoService $photos): RedirectResponse
    {
        abort_unless($user->role === Role::Warga, 404);
        $photos->remove($user);
        ActivityLogger::log('account.photo_removed', "Foto profil {$user->name} dihapus petugas", $user);

        return back()->with('success', 'Foto profil dihapus.');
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
            // Kosong = NIK tidak diubah. NIK lengkap tidak ditampilkan di halaman agar
            // petugas tidak bisa "membantu" membacakannya saat verifikasi reset sandi.
            'nik' => ['nullable', 'digits:16', function ($attr, $value, $fail) use ($user) {
                if (User::query()->where('nik_hash', Nik::hash($value))->whereKeyNot($user->id)->exists()) {
                    $fail('NIK ini sudah dipakai akun lain.');
                }
            }],
        ], [], ['nik' => 'NIK']);
        $data = array_filter($data, fn ($v) => $v !== null && $v !== '');

        $user->update($data);
        $user->selfPerson?->update($data);
        ActivityLogger::log('account.identity_updated', "Nama/NIK akun {$user->name} dikoreksi", $user);

        return back()->with('success', 'Data akun diperbarui.');
    }
}
