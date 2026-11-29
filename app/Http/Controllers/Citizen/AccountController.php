<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountRecovery;
use App\Services\ActivityLogger;
use App\Services\ProfilePhotoService;
use App\Support\ImageCrop;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('citizen.account', ['user' => $request->user()]);
    }

    public function uploadPhoto(Request $request, ProfilePhotoService $photos): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=64,min_height=64'],
            ...ImageCrop::rules(),
        ], [], ['photo' => 'foto profil']);

        try {
            $photos->store($request->user(), $request->file('photo'), $request->input('crop'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['photo' => $e->getMessage()]);
        }

        return back()->with('success', 'Foto profil disimpan.');
    }

    public function destroyPhoto(Request $request, ProfilePhotoService $photos): RedirectResponse
    {
        $photos->remove($request->user());

        return back()->with('success', 'Foto profil dihapus.');
    }

    public function photo(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user->hasPhoto() && Storage::disk('local')->exists($user->photo_path), 404);

        return response()->file(Storage::disk('local')->path($user->photo_path), [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /** Warga mengganti nomor WA sendiri: wajib memasukkan kata sandi. */
    public function updatePhone(Request $request, AccountRecovery $recovery): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $request->validate([
            'phone' => ['required', Phone::RULE, Rule::unique('users', 'phone')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ], ['phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.', 'phone.unique' => 'Nomor ini sudah dipakai akun lain.'],
            ['phone' => 'nomor WhatsApp baru', 'current_password' => 'kata sandi']);

        $old = $recovery->changePhone($user, $request->input('phone'));
        $recovery->endSessions($user, $request->session()->getId());
        ActivityLogger::log('account.phone_changed', "{$user->name} mengganti nomor WA", $user, ['nomor_lama' => AccountRecovery::maskPhone($old)]);

        return redirect()->route('citizen.account')->with('success', 'Nomor WhatsApp diganti. Gunakan nomor baru saat masuk berikutnya.');
    }

    /** Hak akses data pribadi (UU PDP): tampilkan semua data yang disimpan tentang warga ini. */
    public function data(Request $request): View
    {
        return view('citizen.data', $this->collectData($request->user()));
    }

    public function export(Request $request): JsonResponse
    {
        $data = $this->collectData($request->user());
        $user = $data['user'];

        $payload = [
            'diunduh_pada' => now()->toIso8601String(),
            'akun' => [
                'nama' => $user->name, 'nik' => $user->nik, 'nomor_whatsapp' => Phone::display($user->phone),
                'status' => $user->status->label(), 'terdaftar' => $user->created_at->toIso8601String(),
                'persetujuan_privasi' => $user->privacy_accepted_at?->toIso8601String(), 'punya_foto_profil' => $user->hasPhoto(),
            ],
            'orang_tersimpan' => $data['persons']->map(fn ($p) => ['hubungan' => $p->relationship->label()] + $p->toPersonData())->values(),
            'pengajuan' => $data['requests']->map(fn ($r) => [
                'kode' => $r->code, 'jenis_surat' => $r->letterType->name, 'atas_nama' => $r->subject_name,
                'status' => $r->status->label(), 'dibuat' => $r->created_at->toIso8601String(),
                'isian' => $r->data, 'isian_sudah_dihapus' => $r->data_purged_at !== null,
            ])->values(),
        ];

        ActivityLogger::log('account.data_exported', "{$user->name} mengunduh data pribadinya", $user);

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="data-saya-'.now()->format('Ymd').'.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Hapus akun (UU PDP). Ditolak bila masih ada pengajuan yang berjalan.
     * Buku agenda (nomor, jenis, tanggal, nama) tetap disimpan sesuai aturan kearsipan.
     */
    public function destroy(Request $request, ProfilePhotoService $photos, AccountRecovery $recovery): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirm' => ['required', 'in:HAPUS'],
        ], ['confirm.in' => 'Ketik HAPUS dengan huruf besar untuk mengonfirmasi.'], ['current_password' => 'kata sandi']);

        $running = $user->letterRequests()->get()->filter(fn ($r) => ! $r->status->isFinal());
        if ($running->isNotEmpty()) {
            return back()->withErrors(['confirm' => 'Masih ada '.$running->count().' pengajuan yang berjalan. Batalkan atau tunggu sampai selesai, lalu hapus akun.']);
        }

        DB::transaction(function () use ($user, $photos, $recovery) {
            $photos->remove($user);
            foreach ($user->letterRequests()->with('attachments')->get() as $r) {
                foreach ($r->attachments as $a) {
                    Storage::disk('local')->delete($a->path);
                    $a->delete();
                }
                $r->forceFill(['user_id' => null, 'data' => null, 'data_purged_at' => $r->data_purged_at ?? now()])->save();
            }
            ActivityLogger::log('account.deleted', 'Warga menghapus akunnya sendiri', null, ['nama' => $user->name]);
            $recovery->endSessions($user);
            $user->delete();
        });

        // JANGAN Auth::logout() di sini: logout memutar remember_token lalu memanggil
        // $user->save(), dan save() pada model yang sudah dihapus meng-INSERT ulang akun
        // dengan id yang sama. forgetUser() hanya melepas user dari guard.
        Auth::guard()->forgetUser();
        Cookie::queue(Cookie::forget(Auth::guard()->getRecallerName()));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun Anda sudah dihapus. Terima kasih telah memakai layanan ini.');
    }

    private function collectData(User $user): array
    {
        return [
            'user' => $user,
            'persons' => $user->savedPersons()->orderByRaw("relationship = 'self' desc")->orderBy('name')->get(),
            'requests' => $user->letterRequests()->with('letterType')->latest()->get(),
        ];
    }
}
