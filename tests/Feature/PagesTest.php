<?php

use App\Enums\Relationship;
use App\Models\Letter;
use App\Models\User;
use App\Services\RequestWorkflow;
use App\Support\Name;

it('halaman publik dapat dibuka', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/', '/syarat-surat', '/kebijakan-privasi', '/cek-surat', '/masuk', '/daftar', '/logo-desa']);

it('cek keaslian surat: belum sah sebelum TTD, sah sesudahnya, nama hanya tersamar', function () {
    $workflow = app(RequestWorkflow::class);
    $operator = User::factory()->operator()->create();
    $request = $workflow->submit(warga(), letterType(), Relationship::Self, personData(), null);
    $letter = $workflow->approve($request, $operator);
    $check = fn () => $this->post('/cek-surat', ['number' => $letter->number, 'issued_on' => $letter->issued_on->toDateString()]);

    // Sudah bernomor tetapi belum ditandatangani: tidak boleh dinyatakan sah.
    $check()->assertOk()->assertSee('belum sah')->assertDontSee('terdaftar dan sah')
        ->assertSee('B*** S******')->assertDontSee('Budi Santoso')->assertDontSee('1208010101900001');

    $workflow->markPrinted($request->fresh(), $operator);
    $workflow->markSigned($request->fresh(), $operator);
    $check()->assertSee('terdaftar dan sah')->assertSee('B*** S******');

    $this->post('/cek-surat', ['number' => 'PALSU/001', 'issued_on' => today()->toDateString()])
        ->assertOk()->assertSee('tidak ditemukan');

    $letter->update(['status' => 'cancelled']);
    $check()->assertSee('DIBATALKAN');
});

it('surat manual dianggap sah karena ditandatangani di luar sistem', function () {
    $letter = Letter::query()->create([
        'letter_type_id' => letterType()->id, 'number' => '470/099/DESA-DEMO/XI/2026', 'sequence' => 99, 'year' => 2026,
        'issued_on' => today()->toDateString(), 'subject_name' => 'Siti Aminah', 'status' => 'active', 'is_manual' => true,
    ]);

    $this->post('/cek-surat', ['number' => $letter->number, 'issued_on' => today()->toDateString()])
        ->assertSee('terdaftar dan sah')->assertSee('S*** A*****');
});

it('menyamarkan nama: huruf pertama tiap kata dan panjang tetap', function () {
    expect(Name::mask('Ahmad Syahputra'))->toBe('A**** S********')
        ->and(Name::mask('  Ali  '))->toBe('A**');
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
        '/admin/jenis-surat/kode-isian', '/admin/penandatangan', '/admin/staf', '/admin/pengaturan', '/admin/log', '/admin/status-sistem', '/kata-sandi',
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
    $this->actingAs($citizen)->post('/data-keluarga', personData(['relationship' => Relationship::Spouse->value, 'name' => 'Ani', 'consent' => '1']))
        ->assertRedirect('/data-keluarga');

    $spouse = $citizen->savedPersons()->where('name', 'Ani')->first();
    expect($spouse->relationship)->toBe(Relationship::Spouse);

    $this->actingAs($citizen)->delete("/data-keluarga/{$spouse->id}")->assertRedirect();
    $this->actingAs($citizen)->delete("/data-keluarga/{$citizen->selfPerson->id}")->assertForbidden();

    // Pemilik akun tidak bisa mengubah nama/NIK sendiri
    $this->actingAs($citizen)->put("/data-keluarga/{$citizen->selfPerson->id}", personData(['name' => 'Ganti Nama']));
    expect($citizen->selfPerson->fresh()->name)->toBe($citizen->name);
});

it('halaman yang tidak ada memakai tampilan galat desa', function () {
    $this->get('/halaman-yang-tidak-ada')->assertNotFound()
        ->assertSee('Halaman ini tidak ada')->assertSee('Ke beranda');
});

it('kebijakan privasi sesuai fitur yang ada: warga bisa menghapus akun sendiri', function () {
    $this->get('/kebijakan-privasi')->assertOk()
        ->assertSee('Akun › Hapus akun', false)->assertSee('Berapa lama data disimpan')
        ->assertDontSee('menghapus akun, hubungi kantor desa');
});

it('syarat surat menampilkan data formulir, berkas, dan tombol ajukan', function () {
    $this->get('/syarat-surat')->assertOk()
        ->assertSee('Data di formulir')->assertSee('Tidak perlu berkas')->assertSee('Ajukan surat ini')
        ->assertSee(route('login'), false);

    $this->actingAs(warga())->get('/syarat-surat')->assertSee(route('citizen.requests.create', letterType('domisili')), false);
});

it('masuk dengan nomor tanpa awalan 0 (kolom berawalan +62)', function () {
    $user = warga();
    $this->post('/masuk', ['phone' => substr($user->phone, 2), 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});
