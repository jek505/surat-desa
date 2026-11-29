<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\BrandingService;
use App\Support\Color;
use App\Support\Nik;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

function settingsPayload(array $overrides = []): array
{
    return array_merge(collect(Setting::DEFAULTS)->except('logo_path')->map(fn ($v) => $v ?? '')->all(), $overrides);
}

it('admin menyimpan nomor WhatsApp desa dalam format 628', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->put('/admin/pengaturan', settingsPayload(['village_whatsapp' => '0812 3456 7890']))
        ->assertSessionHasNoErrors();

    expect(Setting::get('village_whatsapp'))->toBe('6281234567890');
    $this->get('/')->assertSee('Tanya lewat WhatsApp')->assertSee('wa.me/6281234567890');
});

it('warna utama yang terlalu terang ditolak, yang gelap diterima', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put('/admin/pengaturan', settingsPayload(['brand_color' => '#4CAF7A']))
        ->assertSessionHasErrors('brand_color');

    $this->actingAs($admin)->put('/admin/pengaturan', settingsPayload(['brand_color' => '#1f4e79']))
        ->assertSessionHasNoErrors();
    expect(Setting::get('brand_color'))->toBe('#1F4E79');
    $this->get('/')->assertSee('--color-brand-700: #1F4E79', false);
});

it('hitungan kontras sesuai WCAG', function () {
    expect(round(Color::contrast('#1E4D3A', '#FFFFFF'), 2))->toBe(9.64)
        ->and(Color::readableWithWhite('#F2B705'))->toBeFalse();
});

it('logo desa diunggah ulang sebagai PNG dan dipakai di halaman publik', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $this->get('/logo-desa')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

    $this->actingAs($admin)->post('/admin/pengaturan/logo', ['logo' => UploadedFile::fake()->image('logo.jpg', 800, 600)])
        ->assertSessionHasNoErrors();

    $path = Setting::get('logo_path');
    Storage::disk('local')->assertExists($path);
    $png = Storage::disk('local')->get($path);
    [$w, $h] = getimagesizefromstring($png);
    // Bawaan: seluruh logo 800x600 dimuat di persegi 512, sisa atas-bawah transparan.
    expect($w)->toBe(512)->and($h)->toBe(512)
        ->and((imagecolorat(imagecreatefromstring($png), 256, 2) >> 24) & 0x7F)->toBe(127);
    $this->get('/logo-desa')->assertOk()->assertHeader('Content-Type', 'image/png');

    $this->actingAs($admin)->delete('/admin/pengaturan/logo');
    Storage::disk('local')->assertMissing($path);
    expect(Setting::get('logo_path'))->toBeNull();
});

it('logo bukan gambar ditolak', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post('/admin/pengaturan/logo', ['logo' => UploadedFile::fake()->create('logo.png', 10, 'text/plain')])
        ->assertSessionHasErrors('logo');
});

it('operator tidak bisa membuka status sistem atau mengganti logo', function () {
    $operator = User::factory()->operator()->create();
    $this->actingAs($operator)->get('/admin/status-sistem')->assertForbidden();
    $this->actingAs($operator)->post('/admin/pengaturan/logo')->assertForbidden();
});

it('status sistem menandai NIK_HASH_KEY yang belum diisi', function () {
    $admin = User::factory()->admin()->create();
    config(['suratdesa.nik_hash_key' => null]);
    $this->actingAs($admin)->get('/admin/status-sistem')->assertOk()->assertSee('NIK_HASH_KEY belum diisi');

    config(['suratdesa.nik_hash_key' => 'base64:'.base64_encode(random_bytes(32))]);
    $this->actingAs($admin)->get('/admin/status-sistem')->assertSee('APP_KEY dan NIK_HASH_KEY terisi');
});

it('hash NIK memakai NIK_HASH_KEY bila diisi dan bisa dihitung ulang', function () {
    $user = warga();
    $user->update(['nik' => '1208010101900009']);
    $old = $user->fresh()->nik_hash;

    config(['suratdesa.nik_hash_key' => 'kunci-khusus-nik']);
    expect(Nik::hash('1208010101900009'))->not->toBe($old);

    $this->artisan('suratdesa:hash-ulang-nik')->assertSuccessful();
    expect($user->fresh()->nik_hash)->toBe(hash_hmac('sha256', '1208010101900009', 'kunci-khusus-nik'));
});

it('enkripsi ulang membuka data dengan kunci lama dan menguncinya dengan kunci baru', function () {
    $user = warga();
    $user->update(['nik' => '1208010101900010']);
    $oldKey = config('app.key');
    $newKey = 'base64:'.base64_encode(random_bytes(32));

    config(['app.key' => $newKey, 'app.previous_keys' => [$oldKey]]);
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstances();

    $this->artisan('suratdesa:enkripsi-ulang')->assertSuccessful();

    config(['app.previous_keys' => []]);
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstances();
    User::encryptUsing(app('encrypter'));
    expect($user->fresh()->nik)->toBe('1208010101900010');
});

it('logo boleh diperkecil sehingga ada ruang transparan di sekelilingnya', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    // Potongan 400 px untuk gambar 200x200 di tengah: logo mengecil, tepinya transparan.
    $this->actingAs($admin)->post('/admin/pengaturan/logo', [
        'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        'crop' => ['x' => -100, 'y' => -100, 'size' => 400],
    ])->assertSessionHasNoErrors();

    $image = imagecreatefromstring(Storage::disk('local')->get(Setting::get('logo_path')));
    expect(imagesx($image))->toBe(400)
        ->and((imagecolorat($image, 5, 5) >> 24) & 0x7F)->toBe(127)
        ->and((imagecolorat($image, 200, 200) >> 24) & 0x7F)->toBe(0);
});

it('alamat logo berubah setelah logo diganti agar cache browser tidak menampilkan logo lama', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $before = BrandingService::logoUrl();

    $this->actingAs($admin)->post('/admin/pengaturan/logo', ['logo' => UploadedFile::fake()->image('logo.png', 300, 300)]);

    $after = BrandingService::logoUrl();
    expect($after)->not->toBe($before)->toContain('/logo-desa?v=');
    $this->get('/')->assertSee($after, false);
});
