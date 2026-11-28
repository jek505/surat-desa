<?php

use App\Enums\AccountStatus;
use App\Models\ActivityLog;
use App\Models\User;

it('operator mengaktifkan akun warga', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->pending()->create();

    $this->actingAs($operator)->get('/admin/warga')->assertOk()->assertSee($user->name)->assertSee('wa.me/'.$user->phone);
    $this->actingAs($operator)->post("/admin/warga/{$user->id}/aktifkan")->assertRedirect();

    expect($user->fresh())->status->toBe(AccountStatus::Active)->activated_by->toBe($operator->id);
});

it('operator menolak pendaftaran dengan alasan', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->pending()->create();

    $this->actingAs($operator)->post("/admin/warga/{$user->id}/tolak", ['reason' => 'Bukan warga desa'])->assertRedirect();

    expect($user->fresh())->status->toBe(AccountStatus::Rejected)->rejection_reason->toBe('Bukan warga desa');
});

it('NIK tampil tersamar dan melihat NIK lengkap tercatat di log', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->pending()->create(['nik' => '1208010101900009']);

    $this->actingAs($operator)->get('/admin/warga')->assertSee('1208xxxxxxxx0009')->assertDontSee('1208010101900009');
    $this->actingAs($operator)->getJson("/admin/warga/{$user->id}/nik")->assertJson(['nik' => '1208010101900009']);

    expect(ActivityLog::query()->where('action', 'nik.viewed')->exists())->toBeTrue();
});

it('mencari warga berdasarkan NIK lengkap', function () {
    $operator = User::factory()->operator()->create();
    $user = User::factory()->create(['nik' => '1208010101900077']);

    $this->actingAs($operator)->get('/admin/warga?status=all&q=1208010101900077')->assertSee($user->name);
});

it('reset kata sandi membuat kata sandi sementara', function () {
    $operator = User::factory()->operator()->create();
    $user = warga();

    $this->actingAs($operator)->post("/admin/warga/{$user->id}/reset-sandi")
        ->assertSessionHas('temporary_password');

    expect($user->fresh()->must_change_password)->toBeTrue();
});
