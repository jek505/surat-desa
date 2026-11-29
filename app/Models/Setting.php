<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Nilai bawaan bila belum diatur. */
    public const DEFAULTS = [
        'village_name' => 'Desa Contoh',
        'village_code' => 'DESA-DEMO',
        'district' => 'Kecamatan Contoh',
        'regency' => 'Kabupaten Contoh',
        'province' => 'Provinsi Contoh',
        'village_address' => 'Jl. Contoh No. 1',
        'postal_code' => '00000',
        'service_hours' => 'Senin–Jumat, 08.00–15.00 WIB',
        'village_whatsapp' => null,
        'brand_color' => '#1E4D3A',
        'logo_path' => null,
        'number_pattern' => '{kode}/{urut}/{kode_desa}/{bulan_romawi}/{tahun}',
        'number_padding' => '3',
        'counter_mode' => 'single',
        'revision_expiry_days' => '7',
        'max_requests_per_day' => '0',
        'data_retention_days' => '7',
        'pickup_reminder_days' => '30',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function int(string $key): int
    {
        return (int) static::get($key);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget('settings');
    }
}
