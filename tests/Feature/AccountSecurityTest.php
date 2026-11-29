<?php

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\LetterRequest;
use App\Models\SavedPerson;
use App\Models\User;
use App\Services\SystemStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    RateLimiter::clear('verifikasi-nik:1');
});

// ── Reset kata sandi lewat petugas ─────────────────────────────

it('reset kata sandi ditolak bila 6 digit NIK salah dan dicatat di log', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900123']);
    $hashBefore = $user->password;

    $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi", ['nik_last6' => '999999'])
        ->assertSessionHasErrors('nik_last6')->assertSessionMissing('temporary_password');

    expect($user->fresh()->password)->toBe($hashBefore)
        ->and(ActivityLog::query()->where('action', 'account.verify_failed')->count())->toBe(1);
});

it('reset kata sandi berhasil dengan 6 digit NIK yang benar', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900123']);

    $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi", ['nik_last6' => '900123'])
        ->assertSessionHasNoErrors()->assertSessionHas('temporary_password');

    $fresh = $user->fresh();
    $temp = session('temporary_password')['password'];
    expect($fresh->must_change_password)->toBeTrue()
        ->and(Hash::check($temp, $fresh->password))->toBeTrue()
        ->and($fresh->temporary_password_expires_at->between(now()->addHours(23), now()->addHours(25)))->toBeTrue();
});

it('verifikasi NIK dikunci setelah 3 kali salah, walau percobaan ke-4 benar', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900123']);
    RateLimiter::clear('verifikasi-nik:'.$user->id);

    foreach (range(1, 3) as $_) {
        $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi", ['nik_last6' => '000000']);
    }

    $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi", ['nik_last6' => '900123'])
        ->assertSessionHasErrors(['nik_last6' => 'Verifikasi dikunci karena terlalu banyak percobaan. Coba lagi dalam 30 menit.'])
        ->assertSessionMissing('temporary_password');
});

it('kata sandi sementara yang lewat 24 jam ditolak saat masuk', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900123']);
    $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi", ['nik_last6' => '900123']);
    $temp = session('temporary_password')['password'];
    auth()->logout();

    $this->travel(25)->hours();
    $this->post('/masuk', ['phone' => $user->phone, 'password' => $temp])->assertSessionHasErrors('phone');
    $this->assertGuest();
});

it('kata sandi sementara bisa dipakai dalam 24 jam lalu masa berlakunya dikosongkan setelah diganti', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900123']);
    $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi", ['nik_last6' => '900123']);
    $temp = session('temporary_password')['password'];
    auth()->logout();

    $this->post('/masuk', ['phone' => $user->phone, 'password' => $temp])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
    $this->put('/kata-sandi', ['current_password' => $temp, 'password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
        ->assertSessionHasNoErrors();

    expect($user->fresh())->must_change_password->toBeFalse()->temporary_password_expires_at->toBeNull();
});

// ── Ganti nomor WhatsApp ───────────────────────────────────────

it('warga mengganti nomor WA dengan kata sandi yang benar', function () {
    $user = warga();

    $this->actingAs($user)->put('/akun/nomor-wa', ['phone' => '0812 9999 0001', 'current_password' => 'salah'])
        ->assertSessionHasErrors('current_password');
    $this->actingAs($user)->put('/akun/nomor-wa', ['phone' => '0812 9999 0001', 'current_password' => 'password'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBe('6281299990001');
});

it('nomor WA yang sudah dipakai akun lain ditolak', function () {
    $other = warga();
    $user = warga();

    $this->actingAs($user)->put('/akun/nomor-wa', ['phone' => $other->phone, 'current_password' => 'password'])
        ->assertSessionHasErrors('phone');
});

it('petugas mengganti nomor WA warga setelah verifikasi NIK, nomor lama tersamar di log', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900456', 'phone' => '6281200001111']);

    $this->actingAs($operator)->put("/admin/warga/{$user->id}/nomor-wa", ['phone' => '081277778888', 'nik_last6' => '111111', 'reason' => 'HP hilang'])
        ->assertSessionHasErrors('nik_last6');
    expect($user->fresh()->phone)->toBe('6281200001111');

    $this->actingAs($operator)->put("/admin/warga/{$user->id}/nomor-wa", ['phone' => '081277778888', 'nik_last6' => '900456', 'reason' => 'HP hilang'])
        ->assertSessionHasNoErrors();

    $log = ActivityLog::query()->where('action', 'account.phone_changed')->latest('id')->first();
    expect($user->fresh()->phone)->toBe('6281277778888')
        ->and($log->properties['nomor_lama'])->toBe('0812****1111')
        ->and(json_encode($log->properties))->not->toContain('081200001111');
});

// ── Foto profil ─────────────────────────────────────────────────

it('foto profil disimpan ulang sebagai JPEG 256 px di penyimpanan privat', function () {
    Storage::fake('local');
    $user = warga();

    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('wajah.png', 800, 600)])
        ->assertSessionHasNoErrors();

    $path = $user->fresh()->photo_path;
    expect($path)->toStartWith('avatars/')->toEndWith('.jpg');
    Storage::disk('local')->assertExists($path);
    [$w, $h, $type] = getimagesizefromstring(Storage::disk('local')->get($path));
    expect([$w, $h, $type])->toBe([256, 256, IMAGETYPE_JPEG]);

    $this->actingAs($user)->get('/akun/foto')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
});

it('foto potret dari HP diputar sesuai EXIF lalu EXIF-nya dibuang', function () {
    Storage::fake('local');
    $user = warga();
    // Piksel tersimpan landscape (kuadran: merah, hijau / biru, kuning) + Orientation=6 (putar 90° searah jarum jam).
    $file = new UploadedFile(base_path('tests/fixtures/foto-hp-orientasi-6.jpg'), 'hp.jpg', 'image/jpeg', null, true);

    $this->actingAs($user)->post('/akun/foto', ['photo' => $file])->assertSessionHasNoErrors();

    $stored = Storage::disk('local')->get($user->fresh()->photo_path);
    $image = imagecreatefromstring($stored);
    $rgb = fn (int $x, int $y) => [($c = imagecolorat($image, $x, $y)) >> 16 & 255, $c >> 8 & 255, $c & 255];
    [$r1, $g1, $b1] = $rgb(40, 40);    // setelah diputar: kiri atas = biru
    [$r2, $g2, $b2] = $rgb(216, 40);   // kanan atas = merah
    expect($b1)->toBeGreaterThan(200)->and($r1)->toBeLessThan(60)
        ->and($r2)->toBeGreaterThan(200)->and($b2)->toBeLessThan(60);

    $tmp = tempnam(sys_get_temp_dir(), 'av');
    file_put_contents($tmp, $stored);
    expect(@exif_read_data($tmp)['Orientation'] ?? null)->toBeNull();
    unlink($tmp);
});

it('bagian transparan PNG menjadi putih, bukan hitam', function () {
    Storage::fake('local');
    $user = warga();
    $png = imagecreatetruecolor(200, 200);
    imagesavealpha($png, true);
    imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
    $path = tempnam(sys_get_temp_dir(), 'png').'.png';
    imagepng($png, $path);

    $this->actingAs($user)->post('/akun/foto', ['photo' => new UploadedFile($path, 'logo.png', 'image/png', null, true)])
        ->assertSessionHasNoErrors();

    $image = imagecreatefromstring(Storage::disk('local')->get($user->fresh()->photo_path));
    expect(imagecolorat($image, 128, 128) & 0xFFFFFF)->toBeGreaterThan(0xF0F0F0);
});

function gambarDuaWarna(): UploadedFile
{
    // 400x200: separuh kiri merah, separuh kanan biru.
    $img = imagecreatetruecolor(400, 200);
    imagefilledrectangle($img, 0, 0, 199, 199, imagecolorallocate($img, 220, 20, 20));
    imagefilledrectangle($img, 200, 0, 399, 199, imagecolorallocate($img, 20, 20, 220));
    $path = tempnam(sys_get_temp_dir(), 'dua').'.png';
    imagepng($img, $path);

    return new UploadedFile($path, 'dua.png', 'image/png', null, true);
}

it('foto dipotong sesuai letak yang diatur warga', function () {
    Storage::fake('local');
    $user = warga();

    $this->actingAs($user)->post('/akun/foto', ['photo' => gambarDuaWarna(), 'crop' => ['x' => 200, 'y' => 0, 'size' => 200]])
        ->assertSessionHasNoErrors();

    $image = imagecreatefromstring(Storage::disk('local')->get($user->fresh()->photo_path));
    $c = imagecolorat($image, 128, 128);
    expect([$c >> 16 & 255, $c & 255])->sequence(fn ($r) => $r->toBeLessThan(80), fn ($b) => $b->toBeGreaterThan(160));
});

it('posisi potongan di luar gambar dibatasi ke dalam gambar', function () {
    Storage::fake('local');
    $user = warga();

    $this->actingAs($user)->post('/akun/foto', ['photo' => gambarDuaWarna(), 'crop' => ['x' => -5000, 'y' => 9000, 'size' => 99999]])
        ->assertSessionHasNoErrors();

    // Dibatasi menjadi x=0, y=0, size=200 -> separuh kiri (merah), tanpa area kosong.
    $image = imagecreatefromstring(Storage::disk('local')->get($user->fresh()->photo_path));
    $c = imagecolorat($image, 128, 128);
    expect($c >> 16 & 255)->toBeGreaterThan(160)->and($c & 255)->toBeLessThan(80);
});

it('nilai potongan yang bukan angka ditolak', function () {
    Storage::fake('local');
    $user = warga();

    $this->actingAs($user)->post('/akun/foto', ['photo' => gambarDuaWarna(), 'crop' => ['x' => 'abc', 'y' => 0, 'size' => 10]])
        ->assertSessionHasErrors('crop.x');
    expect($user->fresh()->photo_path)->toBeNull();
});

it('mengganti foto menghapus berkas lama', function () {
    Storage::fake('local');
    $user = warga();
    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
    $old = $user->fresh()->photo_path;
    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('b.jpg', 300, 300)]);

    Storage::disk('local')->assertMissing($old);
});

it('berkas yang bukan gambar ditolak', function () {
    Storage::fake('local');
    $user = warga();

    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')])
        ->assertSessionHasErrors('photo');
    expect($user->fresh()->photo_path)->toBeNull();
});

it('foto warga hanya bisa dilihat pemiliknya dan admin/operator', function () {
    Storage::fake('local');
    $user = warga();
    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);

    $this->actingAs(User::factory()->operator()->create())->get("/admin/warga/{$user->id}/foto")->assertOk();
    $this->actingAs(User::factory()->kades()->create())->get("/admin/warga/{$user->id}/foto")->assertForbidden();
    $this->actingAs(warga())->get("/admin/warga/{$user->id}/foto")->assertForbidden();
    auth()->logout();
    $this->get("/admin/warga/{$user->id}/foto")->assertRedirect('/masuk');
});

it('petugas menghapus foto yang tidak pantas dan tercatat di log', function () {
    Storage::fake('local');
    $user = warga();
    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
    $path = $user->fresh()->photo_path;

    $this->actingAs(User::factory()->operator()->create())->delete("/admin/warga/{$user->id}/foto")->assertRedirect();

    Storage::disk('local')->assertMissing($path);
    expect($user->fresh()->photo_path)->toBeNull()
        ->and(ActivityLog::query()->where('action', 'account.photo_removed')->exists())->toBeTrue();
});

it('halaman akun warga dan daftar warga petugas menampilkan foto', function () {
    Storage::fake('local');
    $user = warga();
    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);

    $this->actingAs($user)->get('/akun')->assertOk()->assertSee('/akun/foto?v=', false)->assertSee('Hapus akun');
    $this->actingAs(User::factory()->operator()->create())->get('/admin/warga?status=all')
        ->assertSee("/admin/warga/{$user->id}/foto?v=", false);
});

// ── Data saya & hapus akun ─────────────────────────────────────

it('warga melihat dan mengunduh data pribadinya', function () {
    $user = User::factory()->create(['nik' => '1208010101900789']);
    $this->actingAs($user)->post('/ajukan/domisili', personData(['name' => $user->name, 'nik' => $user->nik]));

    $this->actingAs($user)->get('/akun/data-saya')->assertOk()->assertSee('Surat Keterangan Domisili')->assertDontSee('1208010101900789');

    $response = $this->actingAs($user)->get('/akun/data-saya/unduh')->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($response->json('akun.nik'))->toBe('1208010101900789')
        ->and($response->json('pengajuan'))->toHaveCount(1)
        ->and(ActivityLog::query()->where('action', 'account.data_exported')->exists())->toBeTrue();
});

it('hapus akun ditolak bila masih ada pengajuan berjalan', function () {
    $user = warga();
    $this->actingAs($user)->post('/ajukan/domisili', personData());

    $this->actingAs($user)->delete('/akun', ['current_password' => 'password', 'confirm' => 'HAPUS'])
        ->assertSessionHasErrors('confirm');
    expect(User::query()->whereKey($user->id)->exists())->toBeTrue();
});

it('hapus akun butuh kata sandi dan ketikan HAPUS', function () {
    $user = warga();

    $this->actingAs($user)->delete('/akun', ['current_password' => 'password', 'confirm' => 'hapus'])->assertSessionHasErrors('confirm');
    $this->actingAs($user)->delete('/akun', ['current_password' => 'salah', 'confirm' => 'HAPUS'])->assertSessionHasErrors('current_password');
    expect(User::query()->whereKey($user->id)->exists())->toBeTrue();
});

it('hapus akun melepas pengajuan selesai dan menghapus isiannya, data keluarga ikut terhapus', function () {
    Storage::fake('local');
    $user = warga();
    $this->actingAs($user)->post('/akun/foto', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
    $photo = $user->fresh()->photo_path;
    $this->actingAs($user)->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->latest('id')->first();
    $request->forceFill(['status' => RequestStatus::Completed])->save();

    $this->actingAs($user)->delete('/akun', ['current_password' => 'password', 'confirm' => 'HAPUS'])
        ->assertSessionHasNoErrors()->assertRedirect(route('home'));

    $this->assertGuest();
    $request->refresh();
    expect(User::query()->whereKey($user->id)->exists())->toBeFalse()
        ->and($request->user_id)->toBeNull()
        ->and($request->data)->toBeNull()
        ->and($request->data_purged_at)->not->toBeNull()
        ->and(SavedPerson::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and(ActivityLog::query()->where('action', 'account.deleted')->exists())->toBeTrue();
    Storage::disk('local')->assertMissing($photo);
});

// ── Izin menyimpan data orang lain ─────────────────────────────

it('menyimpan data orang lain di Data keluarga wajib menyatakan izin', function () {
    $user = warga();
    $payload = collect(personData(['relationship' => Relationship::Child->value, 'name' => 'Anak Budi', 'nik' => '1208010101100002']))->except('purpose')->all();

    $this->actingAs($user)->post('/data-keluarga', $payload)->assertSessionHasErrors('consent');
    $this->actingAs($user)->post('/data-keluarga', $payload + ['consent' => '1'])->assertSessionHasNoErrors();

    expect($user->savedPersons()->where('relationship', Relationship::Child)->first()->consent_at)->not->toBeNull();
});

it('mencentang simpan data orang lain saat pengajuan mencatat waktu izin', function () {
    $user = warga();
    $this->actingAs($user)->post('/ajukan/domisili', personData([
        'relationship' => Relationship::Child->value, 'name' => 'Anak Budi', 'nik' => '1208010101100003', 'save_person' => '1',
    ]))->assertRedirect();

    $person = $user->savedPersons()->where('relationship', Relationship::Child)->first();
    expect($person)->not->toBeNull()->and($person->consent_at)->not->toBeNull();
});

it('status sistem memperingatkan bila sesi tidak disimpan di database', function () {
    $admin = User::factory()->admin()->create();
    config(['session.driver' => 'file']);
    expect(collect(app(SystemStatus::class)->checks())->firstWhere('key', 'sessions')['level'])->toBe('warn');

    config(['session.driver' => 'database']);
    expect(collect(app(SystemStatus::class)->checks())->firstWhere('key', 'sessions')['level'])->toBe('ok');
    $this->actingAs($admin)->get('/admin/status-sistem')->assertOk()->assertSee('Penyimpanan sesi');
});

it('status sistem melaporkan ekstensi GD dan EXIF', function () {
    $check = collect(app(SystemStatus::class)->checks())->firstWhere('key', 'php_extensions');

    expect($check['level'])->toBe('ok')->and($check['status'])->toBe('GD dan EXIF aktif');
});
