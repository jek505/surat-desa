<?php

use App\Enums\LetterStatus;
use App\Enums\Relationship;
use App\Models\Letter;
use App\Models\Setting;
use App\Models\User;
use App\Services\LetterNumberService;
use App\Services\RequestWorkflow;
use Illuminate\Support\Carbon;

function approveNew(string $type = 'domisili'): Letter
{
    $workflow = app(RequestWorkflow::class);
    $request = $workflow->submit(warga(), letterType($type), Relationship::Self, personData(), null);

    return $workflow->approve($request, User::factory()->operator()->create());
}

it('memberikan nomor urut berurutan dengan satu counter', function () {
    expect(approveNew('domisili')->sequence)->toBe(1)
        ->and(approveNew('sktm')->sequence)->toBe(2)
        ->and(approveNew('domisili')->sequence)->toBe(3);
});

it('memakai counter terpisah per jenis surat bila diatur', function () {
    Setting::put(['counter_mode' => 'per_type']);

    expect(approveNew('domisili')->sequence)->toBe(1)
        ->and(approveNew('sktm')->sequence)->toBe(1)
        ->and(approveNew('domisili')->sequence)->toBe(2);
});

it('mengikuti pola nomor dari pengaturan', function () {
    Setting::put(['number_pattern' => '{kode}/{urut}/{kode_desa}/{tahun}', 'village_code' => 'KB', 'number_padding' => 4]);

    expect(approveNew('sktm')->number)->toBe('400/0001/KB/'.now()->year);
});

it('nomor surat yang dibatalkan tidak dipakai ulang', function () {
    $letter = approveNew();
    $operator = User::factory()->operator()->create();
    app(RequestWorkflow::class)->cancelLetter($letter->letterRequest, $operator, 'Salah data');

    expect($letter->fresh()->status)->toBe(LetterStatus::Cancelled)
        ->and(approveNew()->sequence)->toBe(2);
});

it('counter direset setiap tahun', function () {
    approveNew();
    Carbon::setTestNow(now()->addYear()->startOfYear());

    expect(approveNew()->sequence)->toBe(1);
    Carbon::setTestNow();
});

it('surat manual dengan nomor lebih besar menaikkan counter', function () {
    $operator = User::factory()->operator()->create();
    $this->actingAs($operator)->post('/admin/agenda/manual', [
        'letter_type_id' => letterType()->id, 'number' => '470/010/MANUAL', 'sequence' => 10,
        'issued_on' => today()->toDateString(), 'subject_name' => 'Pak Manual',
    ])->assertRedirect(route('staff.agenda.index'));

    expect(approveNew()->sequence)->toBe(11);
});

it('surat manual dengan nomor lebih kecil tidak mengubah counter', function () {
    approveNew();
    approveNew();
    app(LetterNumberService::class)->registerManual(letterType(), '470/001/LAMA', 1, now());

    expect(approveNew()->sequence)->toBe(3);
});

it('menolak nomor manual yang sudah ada', function () {
    $letter = approveNew();
    $this->actingAs(User::factory()->operator()->create())->post('/admin/agenda/manual', [
        'letter_type_id' => letterType()->id, 'number' => $letter->number, 'sequence' => 1,
        'issued_on' => today()->toDateString(), 'subject_name' => 'X',
    ])->assertSessionHasErrors('number');
});

it('counter awal bisa diisi dari buku agenda lama', function () {
    $this->actingAs(User::factory()->admin()->create())->put('/admin/pengaturan/counter', [
        'year' => now()->year, 'scope' => 'all', 'last_number' => 57,
    ])->assertRedirect();

    expect(approveNew()->sequence)->toBe(58);
});

it('pengajuan ditolak tidak memakai nomor', function () {
    $workflow = app(RequestWorkflow::class);
    $request = $workflow->submit(warga(), letterType(), Relationship::Self, personData(), null);
    $workflow->reject($request, User::factory()->operator()->create(), 'Tidak lengkap');

    expect(Letter::query()->count())->toBe(0)->and(approveNew()->sequence)->toBe(1);
});

it('surat manual tanpa nomor lengkap memakai pola penomoran desa', function () {
    $type = letterType();
    $this->actingAs(User::factory()->operator()->create())->post('/admin/agenda/manual', [
        'letter_type_id' => $type->id, 'sequence' => 7, 'issued_on' => today()->toDateString(),
        'subject_name' => 'Pak Manual', 'reason' => 'Listrik padam',
    ])->assertRedirect(route('staff.agenda.index'));

    $expected = app(LetterNumberService::class)->format($type, 7, today());
    expect(Letter::query()->where('number', $expected)->exists())->toBeTrue();
});
