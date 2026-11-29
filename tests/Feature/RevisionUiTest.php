<?php

use App\Enums\Relationship;
use App\Models\LetterRequest;
use App\Models\User;
use App\Services\RequestWorkflow;

function submitted(): LetterRequest
{
    return app(RequestWorkflow::class)->submit(warga(), letterType(), Relationship::Self, personData(), null);
}

it('pesan validasi berbahasa Indonesia untuk catatan perbaikan dan alasan tolak', function () {
    $operator = User::factory()->operator()->create();
    $request = submitted();

    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/perbaikan", ['note' => ''])
        ->assertSessionHasErrors(['note' => 'Catatan perbaikan wajib diisi.']);
    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/tolak", ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Alasan penolakan wajib diisi.']);
});

it('pesan validasi form warga berbahasa Indonesia', function () {
    $this->actingAs(warga())->post('/ajukan/domisili', personData(['name' => '', 'nik' => '123']))
        ->assertSessionHasErrors([
            'name' => 'Nama wajib diisi.',
            'nik' => 'NIK harus 16 digit angka.',
        ]);
});

it('menampilkan tombol WA siap diambil dan sudah diserahkan', function () {
    $operator = User::factory()->operator()->create();
    $workflow = app(RequestWorkflow::class);
    $request = submitted();
    $workflow->approve($request, $operator);
    $workflow->markPrinted($request->fresh(), $operator);
    $workflow->markSigned($request->fresh(), $operator);

    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}")
        ->assertSee('Kabari: surat siap diambil')
        ->assertSee('wa.me/'.$request->user->phone, false)
        ->assertSee(rawurlencode('siap diambil'), false);
    $this->actingAs($operator)->get('/admin/antrean-ttd')->assertSee('Kabari');

    $workflow->handOver($request->fresh(), $operator, 'Budi');
    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}")->assertSee('Kabari: surat sudah diserahkan');
    $this->actingAs($operator)->get('/admin/pengajuan?status=completed')->assertSee('wa.me/'.$request->user->phone, false);
});

it('baris daftar pengajuan dapat diklik', function () {
    $request = submitted();
    $this->actingAs(User::factory()->operator()->create())->get('/admin/pengajuan')
        ->assertSee("window.location = '".route('staff.requests.show', $request)."'", false);
});

it('pratinjau gagal mengembalikan pesan jelas, bukan error 500', function () {
    config(['suratdesa.soffice' => '/tidak/ada/soffice']);
    $request = submitted();

    $this->actingAs($request->user)->get("/pengajuan/{$request->code}/pratinjau")->assertStatus(503);
    $this->actingAs(User::factory()->operator()->create())->get("/admin/pengajuan/{$request->code}/pratinjau")
        ->assertStatus(503)->assertSee('LIBREOFFICE_PATH');
});

it('dasbor admin berisi grafik surat terbit, dasbor operator berisi daftar kerja', function () {
    $workflow = app(RequestWorkflow::class);
    $operator = User::factory()->operator()->create();
    $waiting = submitted();
    $workflow->approve(submitted(), $operator);

    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()
        ->assertSee('Surat terbit per bulan')
        ->assertSee('Per jenis surat')
        ->assertSee('Rata-rata proses');

    $this->actingAs($operator)->get('/admin')->assertOk()
        ->assertSee('Pekerjaan hari ini')
        ->assertSee('Perlu diperiksa')
        ->assertSee($waiting->code);
});

it('warga memiliki halaman akun', function () {
    $this->actingAs(warga())->get('/akun')->assertOk()->assertSee('Ganti kata sandi');
});
