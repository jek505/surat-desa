<?php

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\LetterRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\RequestWorkflow;
use App\Support\Roman;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('menjalankan alur lengkap dari pengajuan sampai selesai', function () {
    $citizen = warga();
    $operator = User::factory()->operator()->create();
    $kades = User::factory()->kades()->create();

    // 1. Warga mengajukan
    $this->actingAs($citizen)->post('/ajukan/domisili', personData())->assertRedirect();
    $request = LetterRequest::query()->firstOrFail();
    expect($request->status)->toBe(RequestStatus::Submitted)
        ->and($request->user_id)->toBe($citizen->id)
        ->and($request->value('nik'))->toBe('1208010101900001');

    // Data isian tersimpan terenkripsi
    expect(DB::table('letter_requests')->value('data'))->not->toContain('Budi Santoso');

    // 2. Operator menyetujui -> nomor surat
    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/setujui")->assertRedirect();
    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Approved)
        ->and($request->letter->number)->toBe('470/001/DESA-DEMO/'.Roman::month(now()->month).'/'.now()->year)
        ->and($request->letter_type_version_id)->not->toBeNull();

    // 3. Unduh untuk dicetak -> Menunggu TTD (Word tidak butuh LibreOffice; PDF diuji terpisah)
    $response = $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}/unduh/docx");
    $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    expect($request->fresh()->status)->toBe(RequestStatus::AwaitingSignature);

    // 4. Kepala desa menandai sudah ditandatangani (sekaligus)
    $this->actingAs($kades)->post('/admin/antrean-ttd', ['ids' => [$request->id]])->assertRedirect();
    expect($request->fresh()->status)->toBe(RequestStatus::Ready);

    // Dashboard warga menampilkan siap diambil
    $this->actingAs($citizen)->get('/beranda')->assertSee('Siap diambil')->assertSee($request->code);

    // 5. Penyerahan (diwakilkan)
    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/serahkan", ['recipient' => 'Ani (istri)'])->assertRedirect();
    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Completed)
        ->and($request->letter->recipient_name)->toBe('Ani (istri)')
        ->and($request->histories()->count())->toBe(5);
});

it('mengajukan surat untuk anggota keluarga dan menyimpan datanya', function () {
    $citizen = warga();

    $this->actingAs($citizen)->post('/ajukan/sktm', personData([
        'relationship' => Relationship::Child->value,
        'name' => 'Rina', 'nik' => '1208015505100003',
        'save_person' => '1',
    ]))->assertRedirect();

    $request = LetterRequest::query()->firstOrFail();
    expect($request->relationship)->toBe(Relationship::Child)
        ->and($request->subject_name)->toBe('Rina')
        ->and($citizen->savedPersons()->where('name', 'Rina')->first()->relationship)->toBe(Relationship::Child);
});

it('mewajibkan kolom tambahan jenis surat', function () {
    $this->actingAs(warga())->post('/ajukan/usaha', personData())
        ->assertSessionHasErrors(['fields.nama_usaha', 'fields.jenis_usaha']);
});

it('menyimpan berkas pendukung hanya untuk jenis surat yang memerlukan', function () {
    Storage::fake('local');
    $type = letterType('usaha');
    $req = $type->requirements()->first();
    $req->update(['is_required' => true]);

    $data = personData(['fields' => ['nama_usaha' => 'Warung Budi', 'jenis_usaha' => 'Kelontong', 'alamat_usaha' => 'Dusun I', 'tahun_mulai_usaha' => 2015]]);
    $this->actingAs($user = warga())->post('/ajukan/usaha', $data)->assertSessionHasErrors('files.'.$req->id);

    $data['files'] = [$req->id => UploadedFile::fake()->image('warung.jpg')];
    $this->actingAs($user)->post('/ajukan/usaha', $data)->assertRedirect();

    $request = LetterRequest::query()->firstOrFail();
    expect($request->attachments)->toHaveCount(1);
    Storage::disk('local')->assertExists($request->attachments->first()->path);

    // SKTM tidak menampilkan kolom unggah
    $this->actingAs($user)->get('/ajukan/sktm')->assertDontSee('Berkas pendukung');
});

it('mengembalikan pengajuan untuk perbaikan lalu warga mengirim ulang', function () {
    $citizen = warga();
    $operator = User::factory()->operator()->create();
    $this->actingAs($citizen)->post('/ajukan/domisili', personData(['nik' => '1208010101900002']));
    $request = LetterRequest::query()->firstOrFail();

    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/perbaikan", ['note' => 'NIK salah'])->assertRedirect();
    $request->refresh();
    expect($request->status)->toBe(RequestStatus::NeedsRevision)
        ->and($request->expires_at->toDateString())->toBe(now()->addDays(7)->toDateString());

    $this->actingAs($citizen)->get("/pengajuan/{$request->code}")->assertSee('NIK salah');
    $this->actingAs($citizen)->put("/pengajuan/{$request->code}/perbaiki", personData(['nik' => '1208010101900003']))->assertRedirect();

    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Submitted)
        ->and($request->value('nik'))->toBe('1208010101900003')
        ->and($request->expires_at)->toBeNull()
        ->and($request->code)->toBe(LetterRequest::query()->first()->code);
});

it('warga membatalkan pengajuan sebelum disetujui', function () {
    $citizen = warga();
    $this->actingAs($citizen)->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->firstOrFail();

    $this->actingAs($citizen)->post("/pengajuan/{$request->code}/batal")->assertRedirect();
    expect($request->fresh()->status)->toBe(RequestStatus::Cancelled);
});

it('warga tidak dapat melihat pengajuan orang lain', function () {
    $this->actingAs(warga())->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->firstOrFail();

    $this->actingAs(warga())->get("/pengajuan/{$request->code}")->assertNotFound();
});

it('menerapkan batas pengajuan per hari bila diatur', function () {
    Setting::put(['max_requests_per_day' => 1]);
    $citizen = warga();

    $this->actingAs($citizen)->post('/ajukan/domisili', personData())->assertRedirect();
    $this->actingAs($citizen)->post('/ajukan/domisili', personData())->assertSessionHasErrors('limit');
});

it('tanpa batas pengajuan secara bawaan', function () {
    $citizen = warga();
    foreach (range(1, 3) as $i) {
        $this->actingAs($citizen)->post('/ajukan/domisili', personData());
    }
    expect(LetterRequest::query()->count())->toBe(3);
});

it('operator membuat pengajuan offline', function () {
    $operator = User::factory()->operator()->create();

    $this->actingAs($operator)->post('/admin/pengajuan-offline/domisili', personData())->assertRedirect();
    $request = LetterRequest::query()->firstOrFail();
    expect($request->user_id)->toBeNull()->and($request->created_by)->toBe($operator->id);
});

it('pengajuan datang langsung bisa langsung disetujui dan dikabari lewat nomor WA yang dicatat', function () {
    $operator = User::factory()->operator()->create();

    $this->actingAs($operator)->post('/admin/pengajuan-offline/domisili', personData(['contact_phone' => '0812-7777-1234', 'approve' => '1']))->assertRedirect();
    $request = LetterRequest::query()->firstOrFail();
    expect($request->status)->toBe(RequestStatus::Approved)
        ->and($request->contactPhone())->toBe('6281277771234')
        ->and($request->whatsappUrl())->toStartWith('https://wa.me/6281277771234');

    // Koreksi data tidak menghapus nomor kontak.
    $this->actingAs($operator)->put("/admin/pengajuan/{$request->code}", personData(['name' => 'Budi S.']))->assertRedirect();
    expect($request->fresh()->contactPhone())->toBe('6281277771234');
});

it('koreksi data setelah disetujui tetap memakai nomor yang sama', function () {
    $operator = User::factory()->operator()->create();
    $this->actingAs(warga())->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->firstOrFail();
    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/setujui");
    $number = $request->fresh()->letter->number;

    $this->actingAs($operator)->put("/admin/pengajuan/{$request->code}", personData(['name' => 'Budi Santosa']))->assertRedirect();

    $request->refresh();
    expect($request->subject_name)->toBe('Budi Santosa')->and($request->letter->number)->toBe($number)
        ->and($request->letter->subject_name)->toBe('Budi Santosa');
});

it('pratinjau warga berupa gambar tanpa nomor surat', function () {
    $citizen = warga();
    $this->actingAs($citizen)->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->firstOrFail();

    $this->actingAs($citizen)->get("/pengajuan/{$request->code}/pratinjau")
        ->assertOk()->assertHeader('content-type', 'image/png');
})->skip(fn () => tanpaLibreOffice(), ALASAN_LIBREOFFICE);

it('warga tidak bisa mengunduh PDF dari panel petugas', function () {
    $citizen = warga();
    $this->actingAs($citizen)->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->firstOrFail();

    $this->actingAs($citizen)->get("/admin/pengajuan/{$request->code}/unduh/pdf")->assertForbidden();
});

it('petugas mengunduh PDF final surat yang disetujui', function () {
    $operator = User::factory()->operator()->create();
    $this->actingAs(warga())->post('/ajukan/domisili', personData());
    $request = LetterRequest::query()->firstOrFail();
    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/setujui");

    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}/unduh/pdf")
        ->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($request->fresh()->status)->toBe(RequestStatus::AwaitingSignature);
})->skip(fn () => tanpaLibreOffice(), ALASAN_LIBREOFFICE);

it('mencetak beberapa surat sekaligus dalam satu berkas ZIP dan mencatat penerima beserta hubungannya', function () {
    $operator = User::factory()->operator()->create();
    $workflow = app(RequestWorkflow::class);
    $a = submitted();
    $b = submitted();
    $workflow->approve($a, $operator);
    $workflow->approve($b, $operator);

    $this->actingAs($operator)->post('/admin/antrean-ttd/cetak', ['ids' => [$a->id, $b->id]])
        ->assertOk()->assertHeader('content-type', 'application/zip');
    expect($a->fresh()->status)->toBe(RequestStatus::AwaitingSignature)
        ->and($b->fresh()->status)->toBe(RequestStatus::AwaitingSignature);

    $workflow->markSigned($a->fresh(), $operator);
    $this->actingAs($operator)->post("/admin/pengajuan/{$a->code}/serahkan", ['recipient' => 'Ani', 'relation' => 'istri pemohon'])->assertRedirect();
    expect($a->fresh()->letter->recipient_name)->toBe('Ani (istri pemohon)');
});

it('surat yang belum dicetak tidak bisa ditandai sudah ditandatangani', function () {
    $operator = User::factory()->operator()->create();
    $kades = User::factory()->create(['role' => Role::Kades]);
    $request = submitted();
    app(RequestWorkflow::class)->approve($request, $operator);

    // Dari detail pengajuan: ditolak dengan pesan, status tetap Disetujui, tanggal cetak tidak diisi.
    $this->actingAs($operator)->post("/admin/pengajuan/{$request->code}/ttd")->assertSessionHas('error');
    // Dari antrean TTD (Kepala Desa): dilewati.
    $this->actingAs($kades)->post('/admin/antrean-ttd', ['ids' => [$request->id]])->assertSessionHas('error');

    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Approved)
        ->and($request->letter->printed_at)->toBeNull()
        ->and($request->letter->signed_at)->toBeNull();

    // Antrean Kepala Desa tidak menampilkan kotak centang untuk surat itu.
    $this->actingAs($kades)->get('/admin/antrean-ttd')->assertOk()
        ->assertDontSee('value="'.$request->id.'"', false)
        ->assertSee('belum dicetak petugas');
});

it('surat yang sudah siap diambil atau selesai tetap bisa dicetak ulang', function () {
    $operator = User::factory()->operator()->create();
    $workflow = app(RequestWorkflow::class);
    $request = submitted();
    $workflow->approve($request, $operator);
    $workflow->markPrinted($request->fresh(), $operator);
    $workflow->markSigned($request->fresh(), $operator);

    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}")->assertSee('Cetak ulang');
    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}/unduh/docx")->assertOk();
    expect($request->fresh()->status)->toBe(RequestStatus::Ready);

    $workflow->handOver($request->fresh(), $operator, 'Budi');
    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}")->assertSee('Cetak ulang');
    $this->actingAs($operator)->get("/admin/pengajuan/{$request->code}/unduh/docx")->assertOk();
    expect(ActivityLog::query()->where('description', 'like', '%cetak ulang%')->count())->toBe(2);
});
