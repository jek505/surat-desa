<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;

it('mendaftarkan warga dengan status menunggu aktivasi', function () {
    $this->post('/daftar', [
        'name' => 'Siti Aminah',
        'nik' => '1208014101950002',
        'phone' => '0812-3456-7890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'privacy' => '1',
    ])->assertRedirect(route('citizen.dashboard'));

    $user = User::query()->where('phone', '6281234567890')->firstOrFail();
    expect($user->status)->toBe(AccountStatus::Pending)
        ->and($user->role)->toBe(Role::Warga)
        ->and($user->nik)->toBe('1208014101950002')
        ->and($user->selfPerson->name)->toBe('Siti Aminah');

    // NIK tersimpan terenkripsi, bukan teks biasa.
    expect(DB::table('users')->where('id', $user->id)->value('nik'))->not->toContain('1208014101950002');
});

it('menolak NIK yang sudah terdaftar', function () {
    $existing = warga();

    $this->post('/daftar', [
        'name' => 'Orang Lain', 'nik' => $existing->nik, 'phone' => '081299999999',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'privacy' => '1',
    ])->assertSessionHasErrors('nik');
});

it('wajib menyetujui kebijakan privasi', function () {
    $this->post('/daftar', [
        'name' => 'A', 'nik' => '1208014101950003', 'phone' => '081211111111',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertSessionHasErrors('privacy');
});

it('masuk dengan nomor WA format 08', function () {
    $user = warga();
    $local = '0'.substr($user->phone, 2);

    $this->post('/masuk', ['phone' => $local, 'password' => 'password'])
        ->assertRedirect(route('citizen.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('membatasi percobaan masuk yang salah', function () {
    $user = warga();
    foreach (range(1, 5) as $i) {
        $this->post('/masuk', ['phone' => $user->phone, 'password' => 'salah']);
    }

    $this->post('/masuk', ['phone' => $user->phone, 'password' => 'password'])
        ->assertSessionHasErrors('phone');
    $this->assertGuest();
});

it('warga yang belum aktif tidak bisa mengajukan surat', function () {
    $user = User::factory()->pending()->create();

    $this->actingAs($user)->get('/beranda')->assertOk()->assertSee('Akun menunggu aktivasi');
    $this->actingAs($user)->get('/ajukan')->assertRedirect(route('citizen.dashboard'));
});

it('akun yang ditolak tidak bisa masuk', function () {
    $user = User::factory()->create(['status' => AccountStatus::Rejected, 'rejection_reason' => 'Bukan warga desa']);

    $this->post('/masuk', ['phone' => $user->phone, 'password' => 'password'])
        ->assertSessionHasErrors('phone');
    $this->assertGuest();
});

it('memaksa ganti kata sandi sementara', function () {
    $user = User::factory()->create(['must_change_password' => true]);

    $this->actingAs($user)->get('/beranda')->assertRedirect(route('password.edit'));
    $this->actingAs($user)->put('/kata-sandi', [
        'current_password' => 'password', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
    ])->assertRedirect(route('citizen.dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse();
});

it('membatasi halaman berdasarkan peran', function () {
    $this->actingAs(warga())->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->kades()->create())->get('/admin/warga')->assertForbidden();
    $this->actingAs(User::factory()->operator()->create())->get('/admin/pengaturan')->assertForbidden();
    $this->actingAs(User::factory()->operator()->create())->get('/admin/warga')->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get('/admin/pengaturan')->assertOk();
});
