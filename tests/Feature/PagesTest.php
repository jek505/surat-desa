<?php

use App\Enums\Relationship;
use App\Models\User;
use App\Services\RequestWorkflow;

it('halaman publik dapat dibuka', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/', '/syarat-surat', '/kebijakan-privasi', '/cek-surat', '/masuk', '/daftar']);

it('cek keaslian surat menampilkan status tanpa data pribadi', function () {
    $workflow = app(RequestWorkflow::class);
    $request = $workflow->submit(warga(), letterType(), Relationship::Self, personData(), null);
    $letter = $workflow->approve($request, User::factory()->operator()->create());

    $this->post('/cek-surat', ['number' => $letter->number, 'issued_on' => $letter->issued_on->toDateString()])
        ->assertOk()->assertSee('terdaftar dan berlaku')->assertDontSee('Budi Santoso')->assertDontSee('1208010101900001');

    $this->post('/cek-surat', ['number' => 'PALSU/001', 'issued_on' => today()->toDateString()])
        ->assertOk()->assertSee('tidak ditemukan');

    $letter->update(['status' => 'cancelled']);
    $this->post('/cek-surat', ['number' => $letter->number, 'issued_on' => $letter->issued_on->toDateString()])
        ->assertSee('DIBATALKAN');
});

it('semua halaman staf dapat dibuka admin', function () {
    $admin = User::factory()->admin()->create();
    $workflow = app(RequestWorkflow::class);
    $request = $workflow->submit(warga(), letterType('usaha'), Relationship::Self, personData(['fields' => ['nama_usaha' => 'Warung']]), null);
    $type = letterType('usaha');

    foreach ([
        '/admin', '/admin/pengajuan', '/admin/pengajuan?status=all', "/admin/pengajuan/{$request->code}",
        "/admin/pengajuan/{$request->code}/ubah", '/admin/pengajuan-offline', '/admin/pengajuan-offline/usaha',
        '/admin/antrean-ttd', '/admin/agenda', '/admin/agenda/manual', '/admin/warga', "/admin/warga/{$request->user_id}",
        '/admin/pengumuman', '/admin/jenis-surat', '/admin/jenis-surat/create', "/admin/jenis-surat/{$type->id}/edit",
        '/admin/jenis-surat/kode-isian', '/admin/penandatangan', '/admin/staf', '/admin/pengaturan', '/admin/log', '/kata-sandi',
    ] as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }

    $this->actingAs($admin)->get('/admin/agenda/ekspor')->assertOk();
});

it('halaman warga dapat dibuka', function () {
    $citizen = warga();
    foreach (['/beranda', '/ajukan', '/ajukan/usaha', '/ajukan/kematian', '/data-keluarga', '/data-keluarga/create', '/kata-sandi'] as $url) {
        $this->actingAs($citizen)->get($url)->assertOk();
    }
});

it('pengumuman aktif tampil di beranda warga', function () {
    $operator = User::factory()->operator()->create();
    $this->actingAs($operator)->post('/admin/pengumuman', ['title' => 'Kades dinas luar', 'body' => 'TTD tertunda', 'is_active' => '1']);

    $this->actingAs(warga())->get('/beranda')->assertSee('Kades dinas luar');
});

it('warga mengelola data keluarga tetapi tidak bisa menghapus data diri', function () {
    $citizen = warga();
    $this->actingAs($citizen)->post('/data-keluarga', personData(['relationship' => Relationship::Spouse->value, 'name' => 'Ani']))
        ->assertRedirect('/data-keluarga');

    $spouse = $citizen->savedPersons()->where('name', 'Ani')->first();
    expect($spouse->relationship)->toBe(Relationship::Spouse);

    $this->actingAs($citizen)->delete("/data-keluarga/{$spouse->id}")->assertRedirect();
    $this->actingAs($citizen)->delete("/data-keluarga/{$citizen->selfPerson->id}")->assertForbidden();

    // Pemilik akun tidak bisa mengubah nama/NIK sendiri
    $this->actingAs($citizen)->put("/data-keluarga/{$citizen->selfPerson->id}", personData(['name' => 'Ganti Nama']));
    expect($citizen->selfPerson->fresh()->name)->toBe($citizen->name);
});
