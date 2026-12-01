<?php

namespace App\Services;

use App\Models\LetterType;

/** Daftar kode isian bawaan beserta contoh nilainya. */
class PlaceholderCatalog
{
    /** @return array<string, array{label: string, group: string, sample: string}> */
    public static function builtIn(): array
    {
        return [
            'nama' => ['label' => 'Nama lengkap', 'group' => 'Data diri', 'sample' => 'Budi Santoso'],
            'nik' => ['label' => 'NIK', 'group' => 'Data diri', 'sample' => '1208010101900001'],
            'tempat_lahir' => ['label' => 'Tempat lahir', 'group' => 'Data diri', 'sample' => 'Simalungun'],
            'tanggal_lahir' => ['label' => 'Tanggal lahir', 'group' => 'Data diri', 'sample' => '1 Januari 1990'],
            'ttl' => ['label' => 'Tempat, tanggal lahir', 'group' => 'Data diri', 'sample' => 'Simalungun, 1 Januari 1990'],
            'jenis_kelamin' => ['label' => 'Jenis kelamin', 'group' => 'Data diri', 'sample' => 'Laki-laki'],
            'agama' => ['label' => 'Agama', 'group' => 'Data diri', 'sample' => 'Islam'],
            'pekerjaan' => ['label' => 'Pekerjaan', 'group' => 'Data diri', 'sample' => 'Petani'],
            'status_perkawinan' => ['label' => 'Status perkawinan', 'group' => 'Data diri', 'sample' => 'Kawin'],
            'kewarganegaraan' => ['label' => 'Kewarganegaraan', 'group' => 'Data diri', 'sample' => 'WNI'],
            'alamat' => ['label' => 'Alamat', 'group' => 'Data diri', 'sample' => 'Dusun I, RT 001/RW 002'],
            'keperluan' => ['label' => 'Keperluan surat', 'group' => 'Pengajuan', 'sample' => 'Persyaratan administrasi'],
            'nomor_surat' => ['label' => 'Nomor surat', 'group' => 'Surat', 'sample' => '470/001/DESA-DEMO/XI/2026'],
            'tanggal_surat' => ['label' => 'Tanggal surat', 'group' => 'Surat', 'sample' => '28 November 2026'],
            'nama_penandatangan' => ['label' => 'Nama penandatangan', 'group' => 'Surat', 'sample' => 'Ahmad Yani'],
            'jabatan_penandatangan' => ['label' => 'Jabatan penandatangan', 'group' => 'Surat', 'sample' => 'Kepala Desa'],
            'nama_penandatangan_2' => ['label' => 'Nama penandatangan 2', 'group' => 'Surat', 'sample' => 'Siti Aminah'],
            'jabatan_penandatangan_2' => ['label' => 'Jabatan penandatangan 2', 'group' => 'Surat', 'sample' => 'Sekretaris Desa'],
            'nama_desa' => ['label' => 'Nama desa', 'group' => 'Desa', 'sample' => 'Desa Contoh'],
            'kecamatan' => ['label' => 'Kecamatan', 'group' => 'Desa', 'sample' => 'Kecamatan Contoh'],
            'kabupaten' => ['label' => 'Kabupaten', 'group' => 'Desa', 'sample' => 'Kabupaten Contoh'],
            'provinsi' => ['label' => 'Provinsi', 'group' => 'Desa', 'sample' => 'Provinsi Contoh'],
            'alamat_desa' => ['label' => 'Alamat kantor desa', 'group' => 'Desa', 'sample' => 'Jl. Contoh No. 1'],
            'kode_pos' => ['label' => 'Kode pos', 'group' => 'Desa', 'sample' => '00000'],
        ];
    }

    /**
     * Klasifikasikan kode isian di template:
     * known (hijau), custom (kuning, jadi kolom isian baru), typo (merah).
     *
     * @return array{known: array, custom: array, typo: array<string, string>}
     */
    public static function classify(array $placeholders, ?LetterType $type = null): array
    {
        $builtIn = array_keys(self::builtIn());
        $existingFields = $type ? $type->fields()->pluck('key')->all() : [];
        $result = ['known' => [], 'custom' => [], 'typo' => []];

        foreach ($placeholders as $key) {
            if (in_array($key, $builtIn, true) || in_array($key, $existingFields, true)) {
                $result['known'][] = $key;

                continue;
            }

            $suggestion = self::closest($key, $builtIn);
            if ($suggestion) {
                $result['typo'][$key] = $suggestion;
            } else {
                $result['custom'][] = $key;
            }
        }

        return $result;
    }

    private static function closest(string $key, array $candidates): ?string
    {
        $best = null;
        $bestDistance = PHP_INT_MAX;
        foreach ($candidates as $candidate) {
            $distance = levenshtein(strtolower($key), $candidate);
            if ($distance < $bestDistance) {
                $best = $candidate;
                $bestDistance = $distance;
            }
        }

        $limit = strlen($key) <= 3 ? 1 : 2;

        return $bestDistance > 0 && $bestDistance <= $limit ? $best : null;
    }

    /** Tulis kode isian lengkap dengan kurung kurawal, misalnya {{nama}}. */
    public static function tag(string $key): string
    {
        return '{'.'{'.$key.'}'.'}';
    }

    public static function labelFromKey(string $key): string
    {
        return ucfirst(str_replace('_', ' ', $key));
    }
}
