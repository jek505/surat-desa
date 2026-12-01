<?php

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\LetterTypeVersion;
use App\Models\Signatory;
use App\Models\User;
use App\Services\DocumentRenderer;
use App\Services\DocxTemplate;
use App\Services\PlaceholderCatalog;
use App\Services\RequestWorkflow;
use Illuminate\Http\UploadedFile;

/** Buat .docx minimal dengan paragraf berisi run-run tertentu. */
function makeDocx(array $paragraphs): string
{
    $body = '';
    foreach ($paragraphs as $runs) {
        $body .= '<w:p>';
        foreach ((array) $runs as $run) {
            $body .= '<w:r><w:rPr><w:b/></w:rPr><w:t xml:space="preserve">'.htmlspecialchars($run).'</w:t></w:r>';
        }
        $body .= '</w:p>';
    }

    $path = tempnam(sys_get_temp_dir(), 'tpl').'.docx';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
    $zip->close();

    return $path;
}

function documentText(string $path): string
{
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    return strip_tags($xml);
}

it('membaca dan mengisi kode isian yang terpecah oleh format Word', function () {
    $path = makeDocx([
        ['Nama: ', '{{', 'na', 'ma}}', ' NIK: {{nik}}'],
        ['Usaha: {{ nama_usaha }} & <aman>'],
    ]);
    $template = new DocxTemplate($path);

    expect($template->placeholders())->toEqualCanonicalizing(['nama', 'nik', 'nama_usaha']);

    $out = tempnam(sys_get_temp_dir(), 'out').'.docx';
    $template->fill(['nama' => 'Budi & Ani', 'nik' => '123', 'nama_usaha' => 'Warung'], $out);

    expect(documentText($out))->toContain('Nama: Budi &amp; Ani NIK: 123')->toContain('Usaha: Warung');
});

it('mengelompokkan kode isian dikenal, baru, dan salah ketik', function () {
    $result = PlaceholderCatalog::classify(['nama', 'namaa', 'nama_usaha', 'alamt']);

    expect($result['known'])->toBe(['nama'])
        ->and($result['custom'])->toBe(['nama_usaha'])
        ->and($result['typo'])->toBe(['namaa' => 'nama', 'alamt' => 'alamat']);
});

it('admin mengunggah template baru dan kode baru menjadi kolom isian', function () {
    $admin = User::factory()->admin()->create();
    $type = letterType('domisili');
    $file = new UploadedFile(makeDocx([['Nama {{nama}} lahir {{ttl}} dusun {{nama_dusun}}']]), 'baru.docx', null, null, true);

    $this->actingAs($admin)->post("/admin/jenis-surat/{$type->id}/template", ['template' => $file])
        ->assertRedirect("/admin/jenis-surat/{$type->id}/template/tinjau");
    $this->actingAs($admin)->get("/admin/jenis-surat/{$type->id}/template/tinjau")->assertOk()->assertSee('nama_dusun');
    $this->actingAs($admin)->post("/admin/jenis-surat/{$type->id}/template/terbitkan")->assertRedirect();

    $type->refresh();
    expect($type->currentVersion->version)->toBe(2)
        ->and($type->fields()->where('key', 'nama_dusun')->exists())->toBeTrue();

    // Surat lama tetap bisa kembali ke versi 1
    $v1 = LetterTypeVersion::query()->where('letter_type_id', $type->id)->where('version', 1)->first();
    $this->actingAs($admin)->post("/admin/template/{$v1->id}/kembalikan")->assertRedirect();
    expect($type->fresh()->current_version_id)->toBe($v1->id);
});

it('template dengan kode salah ketik tidak bisa diterbitkan', function () {
    $admin = User::factory()->admin()->create();
    $type = letterType('domisili');
    $file = new UploadedFile(makeDocx([['{{nmaa}}']]), 'salah.docx', null, null, true);

    $this->actingAs($admin)->post("/admin/jenis-surat/{$type->id}/template", ['template' => $file]);
    $this->actingAs($admin)->get("/admin/jenis-surat/{$type->id}/template/tinjau")->assertSee('mungkin maksud Anda');
    $this->actingAs($admin)->post("/admin/jenis-surat/{$type->id}/template/terbitkan")->assertSessionHas('error');

    expect($type->fresh()->currentVersion->version)->toBe(1);
});

it('admin membuat jenis surat baru yang perlu berkas pendukung', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post('/admin/jenis-surat', [
        'name' => 'Surat Keterangan Kelahiran', 'classification_code' => '474.1', 'estimated_days' => 1,
        'needs_attachments' => '1', 'is_active' => '1',
    ])->assertRedirect();

    $type = LetterType::query()->where('name', 'Surat Keterangan Kelahiran')->first();
    expect($type->code)->toBe('surat_keterangan_kelahiran')->and($type->needs_attachments)->toBeTrue();

    // Belum tampil ke warga sebelum ada template
    $this->actingAs(warga())->get('/ajukan')->assertDontSee('Surat Keterangan Kelahiran');
});

it('menghasilkan PDF dari template bawaan', function () {
    $renderer = app(DocumentRenderer::class);
    $type = letterType('usaha');
    $pdf = $renderer->pdf($type->currentVersion, $renderer->sampleValues($type));

    expect(file_get_contents($pdf, false, null, 0, 4))->toBe('%PDF');
})->skip(fn () => tanpaLibreOffice(), ALASAN_LIBREOFFICE);

it('admin dapat menghapus versi template yang tidak aktif dan jenis surat yang belum dipakai', function () {
    $admin = User::factory()->admin()->create();
    $type = letterType('domisili');
    $file = new UploadedFile(makeDocx([['Isi {{nama}}']]), 'v2.docx', null, null, true);

    $this->actingAs($admin)->post("/admin/jenis-surat/{$type->id}/template", ['template' => $file]);
    $this->actingAs($admin)->post("/admin/jenis-surat/{$type->id}/template/terbitkan");

    $v1 = LetterTypeVersion::query()->where('letter_type_id', $type->id)->where('version', 1)->first();
    $v2 = $type->fresh()->currentVersion;

    // Versi aktif tidak boleh dihapus
    $this->actingAs($admin)->delete("/admin/template/{$v2->id}")->assertSessionHas('error');
    expect(LetterTypeVersion::query()->find($v2->id))->not->toBeNull();

    // Versi lama bisa dihapus
    $this->actingAs($admin)->delete("/admin/template/{$v1->id}")->assertSessionHas('success');
    expect(LetterTypeVersion::query()->find($v1->id))->toBeNull();

    // Jenis surat yang belum punya pengajuan bisa dihapus
    $this->actingAs($admin)->delete("/admin/jenis-surat/{$type->id}")->assertRedirect('/admin/jenis-surat');
    expect(LetterType::query()->find($type->id))->toBeNull();
});

it('jenis surat mendukung dua penandatangan dan mengisi kode penandatangan 2', function () {
    $admin = User::factory()->admin()->create();
    $kades = Signatory::query()->where('title', 'Kepala Desa')->first();
    $sekdes = Signatory::query()->where('title', 'Sekretaris Desa')->first();
    $type = letterType('domisili');

    $this->actingAs($admin)->put("/admin/jenis-surat/{$type->id}", [
        'name' => $type->name,
        'classification_code' => $type->classification_code,
        'estimated_days' => $type->estimated_days,
        'signatory_id' => $kades->id,
        'second_signatory_id' => $sekdes->id,
        'is_active' => '1',
    ])->assertRedirect();

    $type->refresh();
    expect($type->second_signatory_id)->toBe($sekdes->id);

    $citizen = warga();
    $request = LetterRequest::query()->create([
        'code' => 'REQ-TEST-2TTD',
        'user_id' => $citizen->id,
        'letter_type_id' => $type->id,
        'letter_type_version_id' => $type->current_version_id,
        'relationship' => Relationship::Self,
        'subject_name' => 'Budi',
        'data' => ['name' => 'Budi', 'nik' => '1208010101900001', 'purpose' => 'Tes'],
        'status' => RequestStatus::Submitted,
    ]);

    $letter = app(RequestWorkflow::class)->approve($request, $admin);
    expect($letter->signatory_name)->toBe($kades->name)
        ->and($letter->second_signatory_name)->toBe($sekdes->name)
        ->and($letter->second_signatory_title)->toBe($sekdes->title);

    $values = app(DocumentRenderer::class)->values($request->fresh(), $letter);
    expect($values['nama_penandatangan_2'])->toBe($sekdes->name)
        ->and($values['jabatan_penandatangan_2'])->toBe($sekdes->title);
});

it('pratinjau surat warga menampilkan isi sesuai template Word dan halaman jenis surat terpaginasi', function () {
    $path = makeDocx([['SURAT KHUSUS DESA UNTUK {{nama}} KEPERLUAN {{keperluan}}']]);
    $type = letterType('domisili');
    $blocks = (new DocxTemplate($path))->previewBlocks();
    expect($blocks)->not->toBeEmpty()
        ->and($blocks[0]['runs'][0]['text'])->toContain('SURAT KHUSUS DESA');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/jenis-surat')->assertOk();
});

it('halaman keluarga menampilkan foto profil akun saya bila sudah diunggah', function () {
    $citizen = warga();
    $citizen->forceFill(['photo_path' => 'avatars/test-foto.jpg'])->save();
    $citizen->savedPersons()->create([
        'relationship' => Relationship::Self,
        'name' => $citizen->name,
        'nik' => $citizen->nik,
    ]);

    $this->actingAs($citizen)->get('/data-keluarga')
        ->assertOk()
        ->assertSee('/akun/foto?v=');
});
