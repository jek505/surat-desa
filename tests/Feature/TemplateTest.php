<?php

use App\Models\LetterType;
use App\Models\LetterTypeVersion;
use App\Models\User;
use App\Services\DocumentRenderer;
use App\Services\DocxTemplate;
use App\Services\PlaceholderCatalog;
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
