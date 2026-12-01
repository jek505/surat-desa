<?php

use App\Enums\Role;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Citizen;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/logo-desa', [PublicController::class, 'logo'])->name('public.logo');
Route::get('/syarat-surat', [PublicController::class, 'requirements'])->name('public.requirements');
Route::get('/kebijakan-privasi', [PublicController::class, 'privacy'])->name('public.privacy');
Route::get('/cek-surat', [PublicController::class, 'verifyForm'])->name('public.verify');
Route::post('/cek-surat', [PublicController::class, 'verify'])->middleware('throttle:10,1')->name('public.verify.check');

// Masuk dan daftar
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/kata-sandi', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/kata-sandi', [AuthController::class, 'updatePassword'])->name('password.update');
});

// Portal warga
Route::middleware(['auth', 'password.changed', 'role:'.Role::Warga->value])->name('citizen.')->group(function () {
    Route::get('/beranda', Citizen\DashboardController::class)->name('dashboard');
    Route::get('/akun', [Citizen\AccountController::class, 'show'])->name('account');
    Route::get('/akun/foto', [Citizen\AccountController::class, 'photo'])->name('account.photo');
    Route::post('/akun/foto', [Citizen\AccountController::class, 'uploadPhoto'])->middleware('throttle:10,1')->name('account.photo.store');
    Route::delete('/akun/foto', [Citizen\AccountController::class, 'destroyPhoto'])->name('account.photo.destroy');
    Route::put('/akun/nomor-wa', [Citizen\AccountController::class, 'updatePhone'])->middleware('throttle:5,1')->name('account.phone');
    Route::get('/akun/data-saya', [Citizen\AccountController::class, 'data'])->name('account.data');
    Route::get('/akun/data-saya/unduh', [Citizen\AccountController::class, 'export'])->middleware('throttle:5,1')->name('account.export');
    Route::delete('/akun', [Citizen\AccountController::class, 'destroy'])->middleware('throttle:5,1')->name('account.destroy');

    Route::middleware('active')->group(function () {
        Route::get('/ajukan', [Citizen\LetterRequestController::class, 'choose'])->name('requests.choose');
        Route::get('/ajukan/{type:code}', [Citizen\LetterRequestController::class, 'create'])->name('requests.create');
        Route::post('/ajukan/{type:code}', [Citizen\LetterRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
        Route::get('/pengajuan/{letterRequest}', [Citizen\LetterRequestController::class, 'show'])->name('requests.show');
        Route::get('/pengajuan/{letterRequest}/pratinjau', [Citizen\LetterRequestController::class, 'preview'])->middleware('throttle:20,1')->name('requests.preview');
        Route::get('/pengajuan/{letterRequest}/perbaiki', [Citizen\LetterRequestController::class, 'edit'])->name('requests.edit');
        Route::put('/pengajuan/{letterRequest}/perbaiki', [Citizen\LetterRequestController::class, 'update'])->name('requests.update');
        Route::post('/pengajuan/{letterRequest}/batal', [Citizen\LetterRequestController::class, 'cancel'])->name('requests.cancel');
        Route::post('/pengajuan/{letterRequest}/penilaian', [Citizen\SurveyController::class, 'store'])->middleware('throttle:10,1')->name('requests.survey');

        Route::resource('data-keluarga', Citizen\SavedPersonController::class)
            ->parameters(['data-keluarga' => 'person'])->except('show')->names('persons');
    });
});

// Panel petugas desa
Route::prefix('admin')->name('staff.')->middleware(['auth', 'password.changed', 'role:admin,operator,kades'])->group(function () {
    Route::get('/', Staff\DashboardController::class)->name('dashboard');

    // Pengajuan (semua staf dapat melihat)
    Route::get('/pengajuan', [Staff\RequestController::class, 'index'])->name('requests.index');
    Route::get('/pengajuan/{letterRequest}', [Staff\RequestController::class, 'show'])->name('requests.show');
    Route::get('/pengajuan/{letterRequest}/pratinjau', [Staff\RequestController::class, 'preview'])->name('requests.preview');

    // Antrean tanda tangan & buku agenda
    Route::get('/antrean-ttd', [Staff\SignatureQueueController::class, 'index'])->name('signatures.index');
    Route::post('/antrean-ttd', [Staff\SignatureQueueController::class, 'sign'])->name('signatures.sign');
    Route::post('/pengajuan/{letterRequest}/ttd', [Staff\RequestController::class, 'sign'])->name('requests.sign');
    Route::get('/agenda', [Staff\AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/agenda/ekspor', [Staff\AgendaController::class, 'export'])->name('agenda.export');

    // Admin & operator
    Route::get('/survei-kepuasan', Staff\SurveyController::class)->name('surveys');

    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/warga', [Staff\CitizenController::class, 'index'])->name('citizens.index');
        Route::get('/warga/{user}', [Staff\CitizenController::class, 'show'])->name('citizens.show');
        Route::post('/warga/{user}/aktifkan', [Staff\CitizenController::class, 'activate'])->name('citizens.activate');
        Route::post('/warga/{user}/tolak', [Staff\CitizenController::class, 'reject'])->name('citizens.reject');
        Route::post('/warga/{user}/reset-sandi', [Staff\CitizenController::class, 'resetPassword'])->name('citizens.reset');
        Route::put('/warga/{user}/nomor-wa', [Staff\CitizenController::class, 'changePhone'])->name('citizens.phone');
        Route::get('/warga/{user}/foto', [Staff\CitizenController::class, 'photo'])->name('citizens.photo');
        Route::delete('/warga/{user}/foto', [Staff\CitizenController::class, 'destroyPhoto'])->name('citizens.photo.destroy');
        Route::get('/warga/{user}/nik', [Staff\CitizenController::class, 'revealNik'])->name('citizens.nik');
        Route::put('/warga/{user}/identitas', [Staff\CitizenController::class, 'updateIdentity'])->name('citizens.identity');

        Route::post('/antrean-ttd/cetak', [Staff\SignatureQueueController::class, 'print'])->name('signatures.print');

        Route::get('/pengajuan-offline', [Staff\RequestController::class, 'chooseOffline'])->name('requests.offline');
        Route::get('/pengajuan-offline/{type:code}', [Staff\RequestController::class, 'createOffline'])->name('requests.offline.create');
        Route::post('/pengajuan-offline/{type:code}', [Staff\RequestController::class, 'storeOffline'])->name('requests.offline.store');
        Route::get('/pengajuan/{letterRequest}/ubah', [Staff\RequestController::class, 'edit'])->name('requests.edit');
        Route::put('/pengajuan/{letterRequest}', [Staff\RequestController::class, 'update'])->name('requests.update');
        Route::post('/pengajuan/{letterRequest}/perbaikan', [Staff\RequestController::class, 'revision'])->name('requests.revision');
        Route::post('/pengajuan/{letterRequest}/tolak', [Staff\RequestController::class, 'reject'])->name('requests.reject');
        Route::post('/pengajuan/{letterRequest}/setujui', [Staff\RequestController::class, 'approve'])->name('requests.approve');
        Route::post('/pengajuan/{letterRequest}/serahkan', [Staff\RequestController::class, 'handOver'])->name('requests.handover');
        Route::post('/pengajuan/{letterRequest}/batalkan-surat', [Staff\RequestController::class, 'cancelLetter'])->name('requests.cancel-letter');
        Route::get('/pengajuan/{letterRequest}/unduh/{format}', [Staff\RequestController::class, 'download'])->name('requests.download');
        Route::get('/pengajuan/{letterRequest}/nik', [Staff\RequestController::class, 'revealNik'])->name('requests.nik');
        Route::get('/lampiran/{attachment}', [Staff\RequestController::class, 'attachment'])->name('attachments.show');

        Route::get('/agenda/manual', [Staff\AgendaController::class, 'createManual'])->name('agenda.manual');
        Route::post('/agenda/manual', [Staff\AgendaController::class, 'storeManual'])->name('agenda.manual.store');
        Route::post('/agenda/{letter}/batal', [Staff\AgendaController::class, 'cancelManual'])->name('agenda.cancel');

        Route::patch('/pengumuman/{announcement}/aktif', [Staff\AnnouncementController::class, 'toggle'])->name('announcements.toggle');
        Route::resource('pengumuman', Staff\AnnouncementController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['pengumuman' => 'announcement'])->names('announcements');
    });

    // Khusus admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/jenis-surat/kode-isian', [Staff\LetterTypeController::class, 'codes'])->name('letter-types.codes');
        Route::resource('jenis-surat', Staff\LetterTypeController::class)->except(['show'])
            ->parameters(['jenis-surat' => 'letterType'])->names('letter-types');
        Route::post('/jenis-surat/{letterType}/duplikat', [Staff\LetterTypeController::class, 'duplicate'])->name('letter-types.duplicate');
        Route::get('/jenis-surat/{letterType}/pratinjau', [Staff\LetterTypeController::class, 'preview'])->name('letter-types.preview');
        Route::post('/jenis-surat/{letterType}/template', [Staff\LetterTypeController::class, 'uploadTemplate'])->name('letter-types.upload');
        Route::get('/jenis-surat/{letterType}/template/tinjau', [Staff\LetterTypeController::class, 'review'])->name('letter-types.review');
        Route::get('/jenis-surat/{letterType}/template/tinjau/gambar', [Staff\LetterTypeController::class, 'reviewPreview'])->name('letter-types.review-preview');
        Route::post('/jenis-surat/{letterType}/template/terbitkan', [Staff\LetterTypeController::class, 'publish'])->name('letter-types.publish');
        Route::post('/jenis-surat/{letterType}/template/batal', [Staff\LetterTypeController::class, 'cancelReview'])->name('letter-types.cancel-review');
        Route::get('/template/{version}/unduh', [Staff\LetterTypeController::class, 'downloadVersion'])->name('letter-types.version.download');
        Route::post('/template/{version}/kembalikan', [Staff\LetterTypeController::class, 'restoreVersion'])->name('letter-types.version.restore');
        Route::delete('/template/{version}', [Staff\LetterTypeController::class, 'destroyVersion'])->name('letter-types.version.destroy');
        Route::post('/jenis-surat/{letterType}/kolom', [Staff\LetterTypeController::class, 'storeField'])->name('letter-types.fields.store');
        Route::put('/kolom/{field}', [Staff\LetterTypeController::class, 'updateField'])->name('letter-types.fields.update');
        Route::delete('/kolom/{field}', [Staff\LetterTypeController::class, 'destroyField'])->name('letter-types.fields.destroy');
        Route::post('/jenis-surat/{letterType}/berkas', [Staff\LetterTypeController::class, 'storeRequirement'])->name('letter-types.requirements.store');
        Route::put('/berkas/{requirement}', [Staff\LetterTypeController::class, 'updateRequirement'])->name('letter-types.requirements.update');
        Route::delete('/berkas/{requirement}', [Staff\LetterTypeController::class, 'destroyRequirement'])->name('letter-types.requirements.destroy');

        Route::get('/penandatangan', [Staff\SignatoryController::class, 'index'])->name('signatories.index');
        Route::post('/penandatangan', [Staff\SignatoryController::class, 'store'])->name('signatories.store');
        Route::put('/penandatangan/{signatory}', [Staff\SignatoryController::class, 'update'])->name('signatories.update');

        Route::get('/staf', [Staff\StaffUserController::class, 'index'])->name('users.index');
        Route::post('/staf', [Staff\StaffUserController::class, 'store'])->name('users.store');
        Route::put('/staf/{user}', [Staff\StaffUserController::class, 'update'])->name('users.update');
        Route::post('/staf/{user}/reset-sandi', [Staff\StaffUserController::class, 'resetPassword'])->name('users.reset');

        Route::get('/pengaturan', [Staff\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [Staff\SettingController::class, 'update'])->name('settings.update');
        Route::put('/pengaturan/counter', [Staff\SettingController::class, 'updateCounter'])->name('settings.counter');

        Route::get('/log', Staff\ActivityLogController::class)->name('logs');
        Route::get('/status-sistem', Staff\SystemStatusController::class)->name('system');
        Route::post('/pengaturan/logo', [Staff\SettingController::class, 'uploadLogo'])->name('settings.logo');
        Route::delete('/pengaturan/logo', [Staff\SettingController::class, 'removeLogo'])->name('settings.logo.remove');
    });
});
