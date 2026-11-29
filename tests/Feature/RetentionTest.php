<?php

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\User;
use App\Services\RequestWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

function newRequest(string $type = 'domisili', array $files = []): LetterRequest
{
    return app(RequestWorkflow::class)->submit(warga(), letterType($type), Relationship::Self, personData(), null, $files);
}

it('pengajuan perlu perbaikan kedaluwarsa setelah 7 hari kalender', function () {
    $request = newRequest();
    app(RequestWorkflow::class)->requestRevision($request, User::factory()->operator()->create(), 'Perbaiki alamat');

    $this->artisan('suratdesa:perawatan')->assertSuccessful();
    expect($request->fresh()->status)->toBe(RequestStatus::NeedsRevision);

    Carbon::setTestNow(now()->addDays(7)->addMinute());
    $this->artisan('suratdesa:perawatan')->assertSuccessful();
    expect($request->fresh()->status)->toBe(RequestStatus::Expired);
    Carbon::setTestNow();
});

it('pengajuan yang menunggu petugas tidak kedaluwarsa', function () {
    $request = newRequest();
    Carbon::setTestNow(now()->addDays(30));
    $this->artisan('suratdesa:perawatan');
    expect($request->fresh()->status)->toBe(RequestStatus::Submitted);
    Carbon::setTestNow();
});

it('berkas pendukung dihapus setelah pengajuan selesai diproses', function () {
    Storage::fake('local');
    $req = letterType('usaha')->requirements()->first();
    $request = newRequest('usaha', [$req->id => UploadedFile::fake()->image('foto.jpg')]);
    $path = $request->attachments()->first()->path;

    $this->artisan('suratdesa:perawatan');
    Storage::disk('local')->assertExists($path);

    app(RequestWorkflow::class)->reject($request, User::factory()->operator()->create(), 'Bukan warga');
    $this->artisan('suratdesa:perawatan');

    Storage::disk('local')->assertMissing($path);
    expect($request->attachments()->count())->toBe(0);
});

it('data isian dihapus 7 hari setelah selesai, buku agenda tetap', function () {
    $workflow = app(RequestWorkflow::class);
    $operator = User::factory()->operator()->create();
    $request = newRequest();
    $workflow->approve($request, $operator);
    $request->refresh();
    $workflow->markPrinted($request, $operator);
    $workflow->markSigned($request->refresh(), $operator);
    $workflow->handOver($request->refresh(), $operator, 'Budi');

    Carbon::setTestNow(now()->addDays(6));
    $this->artisan('suratdesa:perawatan');
    expect($request->fresh()->data)->not->toBeNull();

    Carbon::setTestNow(now()->addDays(2));
    $this->artisan('suratdesa:perawatan');
    $request->refresh();
    expect($request->data)->toBeNull()
        ->and($request->isPurged())->toBeTrue()
        ->and($request->letter->number)->not->toBeEmpty()
        ->and($request->letter->subject_name)->toBe('Budi Santoso');
    Carbon::setTestNow();

    // Tidak bisa dicetak ulang
    $this->actingAs($operator)->from("/admin/pengajuan/{$request->code}")
        ->get("/admin/pengajuan/{$request->code}/unduh/pdf")
        ->assertRedirect()->assertSessionHas('error');
});
