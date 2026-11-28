<?php

namespace App\Support;

use App\Enums\Relationship;
use App\Models\LetterType;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** Aturan validasi dan pengambilan data form pengajuan surat. */
class LetterForm
{
    public static function personRules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => ['required', 'string', 'max:150'],
            $prefix.'nik' => ['required', 'digits:16'],
            $prefix.'birth_place' => ['required', 'string', 'max:100'],
            $prefix.'birth_date' => ['required', 'date', 'before_or_equal:today'],
            $prefix.'gender' => ['required', Rule::in(Options::GENDERS)],
            $prefix.'religion' => ['required', Rule::in(Options::RELIGIONS)],
            $prefix.'occupation' => ['required', 'string', 'max:100'],
            $prefix.'marital_status' => ['required', Rule::in(Options::MARITAL)],
            $prefix.'nationality' => ['required', Rule::in(Options::NATIONALITY)],
            $prefix.'address' => ['required', 'string', 'max:500'],
        ];
    }

    /** @param  bool  $filesOptional  true saat perbaikan bila berkas sudah pernah diunggah */
    public static function rules(LetterType $type, array $existingRequirementIds = [], bool $withRelationship = true): array
    {
        $rules = self::personRules() + [
            'purpose' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($withRelationship) {
            $rules['relationship'] = ['required', Rule::enum(Relationship::class)];
        }

        foreach ($type->fields as $field) {
            $fieldRules = [$field->is_required ? 'required' : 'nullable'];
            $fieldRules[] = match ($field->type) {
                'date' => 'date',
                'number' => 'numeric',
                'textarea' => 'max:1000',
                default => 'max:255',
            };
            $rules['fields.'.$field->key] = $fieldRules;
        }

        if ($type->needs_attachments) {
            $maxKb = config('suratdesa.max_attachment_kb');
            foreach ($type->requirements as $requirement) {
                $required = $requirement->is_required && ! in_array($requirement->id, $existingRequirementIds, true);
                $rules['files.'.$requirement->id] = [$required ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.$maxKb];
            }
        }

        return $rules;
    }

    public static function attributes(LetterType $type): array
    {
        $attributes = [
            'name' => 'nama', 'nik' => 'NIK', 'birth_place' => 'tempat lahir', 'birth_date' => 'tanggal lahir',
            'gender' => 'jenis kelamin', 'religion' => 'agama', 'occupation' => 'pekerjaan',
            'marital_status' => 'status perkawinan', 'nationality' => 'kewarganegaraan', 'address' => 'alamat',
            'purpose' => 'keperluan', 'relationship' => 'hubungan dengan pemohon',
        ];
        foreach ($type->fields as $field) {
            $attributes['fields.'.$field->key] = strtolower($field->label);
        }
        foreach ($type->requirements as $requirement) {
            $attributes['files.'.$requirement->id] = $requirement->name;
        }

        return $attributes;
    }

    public static function data(Request $request, LetterType $type): array
    {
        $data = $request->only(['name', 'nik', 'birth_place', 'birth_date', 'gender', 'religion', 'occupation', 'marital_status', 'nationality', 'address', 'purpose']);
        $data['fields'] = [];
        foreach ($type->fields as $field) {
            $data['fields'][$field->key] = $request->input('fields.'.$field->key);
        }

        return $data;
    }

    /** @return array<int, UploadedFile> */
    public static function files(Request $request, LetterType $type): array
    {
        if (! $type->needs_attachments) {
            return [];
        }

        return array_filter((array) $request->file('files', []));
    }
}
