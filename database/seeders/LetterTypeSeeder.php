<?php

namespace Database\Seeders;

use App\Models\LetterType;
use App\Models\Signatory;
use App\Services\TemplateService;
use Illuminate\Database\Seeder;

/** Jenis surat contoh beserta template Word-nya. */
class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $kades = Signatory::query()->where('title', 'Kepala Desa')->first();
        $templates = app(TemplateService::class);

        $types = [
            ['code' => 'domisili', 'name' => 'Surat Keterangan Domisili', 'classification_code' => '470', 'estimated_days' => 1,
                'description' => 'Menerangkan tempat tinggal warga di desa.'],
            ['code' => 'sktm', 'name' => 'Surat Keterangan Tidak Mampu (SKTM)', 'classification_code' => '400', 'estimated_days' => 2,
                'description' => 'Untuk keringanan biaya sekolah, kesehatan, atau bantuan sosial.'],
            ['code' => 'usaha', 'name' => 'Surat Keterangan Usaha', 'classification_code' => '510', 'estimated_days' => 2,
                'description' => 'Menerangkan bahwa warga memiliki usaha, misalnya untuk pengajuan pinjaman.',
                'needs_attachments' => true,
                'fields' => [
                    ['key' => 'nama_usaha', 'label' => 'Nama usaha'],
                    ['key' => 'jenis_usaha', 'label' => 'Jenis usaha'],
                    ['key' => 'alamat_usaha', 'label' => 'Alamat usaha', 'type' => 'textarea'],
                    ['key' => 'tahun_mulai_usaha', 'label' => 'Mulai usaha sejak tahun', 'type' => 'number'],
                ],
                'requirements' => [['name' => 'Foto tempat usaha', 'is_required' => false]]],
            ['code' => 'skck', 'name' => 'Surat Pengantar SKCK', 'classification_code' => '300', 'estimated_days' => 1,
                'description' => 'Pengantar untuk mengurus SKCK di kepolisian.'],
            ['code' => 'belum_menikah', 'name' => 'Surat Keterangan Belum Menikah', 'classification_code' => '474.2', 'estimated_days' => 1,
                'description' => 'Menerangkan bahwa warga belum pernah menikah.'],
            ['code' => 'kematian', 'name' => 'Surat Keterangan Kematian', 'classification_code' => '474.3', 'estimated_days' => 1,
                'description' => 'Isi data diri almarhum/almarhumah di bagian data diri.',
                'needs_attachments' => true,
                'fields' => [
                    ['key' => 'tanggal_meninggal', 'label' => 'Tanggal meninggal', 'type' => 'date'],
                    ['key' => 'tempat_meninggal', 'label' => 'Tempat meninggal'],
                    ['key' => 'sebab_kematian', 'label' => 'Sebab kematian'],
                    ['key' => 'nama_pelapor', 'label' => 'Nama pelapor'],
                ],
                'requirements' => [['name' => 'Surat keterangan kematian dari RS/puskesmas/bidan', 'is_required' => false]]],
        ];

        foreach ($types as $sort => $data) {
            if (LetterType::query()->where('code', $data['code'])->exists()) {
                continue;
            }

            $type = LetterType::query()->create([
                'code' => $data['code'],
                'name' => $data['name'],
                'classification_code' => $data['classification_code'],
                'description' => $data['description'],
                'estimated_days' => $data['estimated_days'],
                'needs_attachments' => $data['needs_attachments'] ?? false,
                'signatory_id' => $kades?->id,
                'sort' => $sort,
            ]);

            foreach ($data['fields'] ?? [] as $i => $field) {
                $type->fields()->create($field + ['type' => 'text', 'is_required' => true, 'sort' => $i]);
            }
            foreach ($data['requirements'] ?? [] as $i => $req) {
                $type->requirements()->create($req + ['sort' => $i]);
            }

            $templates->store($type, database_path('seeders/templates/'.$data['code'].'.docx'), $data['code'].'.docx');
        }
    }
}
