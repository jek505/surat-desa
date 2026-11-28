<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\LetterCounter;
use App\Models\LetterType;
use App\Models\Setting;
use App\Support\Roman;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Penomoran surat otomatis dari pola di Pengaturan Desa. */
class LetterNumberService
{
    public function scope(LetterType $type): string
    {
        return Setting::get('counter_mode') === 'per_type' ? 'type:'.$type->id : 'all';
    }

    /**
     * Ambil nomor berikutnya. Harus dipanggil di dalam DB::transaction()
     * agar penguncian baris mencegah nomor ganda.
     *
     * @return array{number: string, sequence: int, year: int}
     */
    public function next(LetterType $type, Carbon $date): array
    {
        $year = (int) $date->year;
        $scope = $this->scope($type);

        LetterCounter::query()->firstOrCreate(['year' => $year, 'scope' => $scope], ['last_number' => 0]);

        $counter = LetterCounter::query()
            ->where('year', $year)->where('scope', $scope)
            ->lockForUpdate()->firstOrFail();

        $sequence = $counter->last_number + 1;
        $number = $this->format($type, $sequence, $date);

        // Lewati nomor yang sudah dipakai (misalnya dari input manual).
        while (Letter::query()->where('number', $number)->exists()) {
            $sequence++;
            $number = $this->format($type, $sequence, $date);
        }

        $counter->update(['last_number' => $sequence]);

        return ['number' => $number, 'sequence' => $sequence, 'year' => $year];
    }

    public function format(LetterType $type, int $sequence, Carbon $date): string
    {
        $padding = max(1, Setting::int('number_padding'));

        return strtr(Setting::get('number_pattern'), [
            '{kode}' => $type->classification_code,
            '{urut}' => str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT),
            '{kode_desa}' => Setting::get('village_code'),
            '{bulan_romawi}' => Roman::month((int) $date->month),
            '{bulan}' => $date->format('m'),
            '{tahun}' => $date->format('Y'),
        ]);
    }

    /** Catat nomor dari surat manual; counter naik hanya bila nomor manual lebih besar. */
    public function registerManual(LetterType $type, string $number, int $sequence, Carbon $date): void
    {
        if (Letter::query()->where('number', $number)->exists()) {
            throw new InvalidArgumentException('Nomor surat sudah ada di buku agenda.');
        }

        DB::transaction(function () use ($type, $sequence, $date) {
            $counter = LetterCounter::query()->firstOrCreate(
                ['year' => $date->year, 'scope' => $this->scope($type)],
                ['last_number' => 0],
            );
            $counter = LetterCounter::query()->whereKey($counter->id)->lockForUpdate()->first();
            if ($sequence > $counter->last_number) {
                $counter->update(['last_number' => $sequence]);
            }
        });
    }

    /** Atur nomor urut terakhir (misalnya dari buku agenda lama). */
    public function setLast(int $year, string $scope, int $last): void
    {
        LetterCounter::query()->updateOrCreate(['year' => $year, 'scope' => $scope], ['last_number' => $last]);
    }
}
