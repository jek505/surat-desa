<?php

namespace App\Services;

use App\Models\LetterType;
use App\Models\LetterTypeVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Menyimpan template Word sebagai versi baru sebuah jenis surat. */
class TemplateService
{
    /**
     * Periksa file template.
     *
     * @return array{placeholders: array, known: array, custom: array, typo: array}
     */
    public function inspect(string $path, ?LetterType $type = null): array
    {
        $placeholders = (new DocxTemplate($path))->placeholders();

        return ['placeholders' => $placeholders] + PlaceholderCatalog::classify($placeholders, $type);
    }

    /** Simpan file sebagai versi baru dan buat kolom isian untuk kode buatan sendiri. */
    public function store(LetterType $type, string $sourcePath, ?string $originalName = null, ?User $by = null): LetterTypeVersion
    {
        $report = $this->inspect($sourcePath, $type);

        return DB::transaction(function () use ($type, $sourcePath, $originalName, $by, $report) {
            $versionNumber = (int) $type->versions()->max('version') + 1;
            $path = 'templates/'.$type->code.'/v'.$versionNumber.'-'.Str::random(6).'.docx';
            Storage::disk('local')->put($path, File::get($sourcePath));

            $sort = (int) $type->fields()->max('sort');
            foreach ($report['custom'] as $key) {
                $type->fields()->firstOrCreate(['key' => $key], [
                    'label' => PlaceholderCatalog::labelFromKey($key),
                    'type' => 'text',
                    'is_required' => true,
                    'sort' => ++$sort,
                ]);
            }

            $version = $type->versions()->create([
                'version' => $versionNumber,
                'file_path' => $path,
                'original_name' => $originalName,
                'placeholders' => $report['placeholders'],
                'uploaded_by' => $by?->id,
            ]);

            $type->update(['current_version_id' => $version->id]);
            ActivityLogger::log('template.uploaded', "Template {$type->name} versi {$versionNumber} diterbitkan", $type);

            return $version;
        });
    }
}
