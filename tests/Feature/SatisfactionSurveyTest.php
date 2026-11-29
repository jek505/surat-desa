<?php

use App\Enums\Relationship;
use App\Models\LetterRequest;
use App\Models\SatisfactionSurvey;
use App\Models\User;
use App\Services\RequestWorkflow;
use App\Services\SatisfactionSurveyService;

function completedRequest(?User $owner = null): LetterRequest
{
    $workflow = app(RequestWorkflow::class);
    $operator = User::factory()->operator()->create();
    $request = $workflow->submit($owner ?? warga(), letterType(), Relationship::Self, personData(), null);
    $workflow->approve($request, $operator);
    $workflow->markPrinted($request->fresh(), $operator);
    $workflow->markSigned($request->fresh(), $operator);
    $workflow->handOver($request->fresh(), $operator, 'Budi');

    return $request->fresh();
}

it('warga menilai layanan setelah surat selesai', function () {
    $request = completedRequest();

    $this->actingAs($request->user)->get("/pengajuan/{$request->code}")->assertOk()->assertSee('Bagaimana pelayanan kami?');

    $this->actingAs($request->user)->post("/pengajuan/{$request->code}/penilaian", ['rating' => 4, 'comment' => 'Cepat dan ramah'])
        ->assertRedirect("/pengajuan/{$request->code}");

    $survey = SatisfactionSurvey::query()->sole();
    expect($survey->rating)->toBe(4)
        ->and($survey->comment)->toBe('Cepat dan ramah')
        ->and($survey->letter_type_id)->toBe($request->letter_type_id);

    $this->actingAs($request->user)->get("/pengajuan/{$request->code}")
        ->assertSee('Terima kasih atas penilaian Anda')->assertDontSee('Bagaimana pelayanan kami?');
});

it('penilaian hanya sekali dan hanya untuk surat selesai milik sendiri', function () {
    $request = completedRequest();
    $this->actingAs($request->user)->post("/pengajuan/{$request->code}/penilaian", ['rating' => 5]);
    $this->actingAs($request->user)->post("/pengajuan/{$request->code}/penilaian", ['rating' => 1])->assertSessionHas('error');
    expect(SatisfactionSurvey::query()->count())->toBe(1);

    // Belum selesai
    $pending = app(RequestWorkflow::class)->submit($owner = warga(), letterType(), Relationship::Self, personData(), null);
    $this->actingAs($owner)->get("/pengajuan/{$pending->code}")->assertDontSee('Bagaimana pelayanan kami?');
    $this->actingAs($owner)->post("/pengajuan/{$pending->code}/penilaian", ['rating' => 5])->assertSessionHas('error');

    // Milik orang lain
    $other = completedRequest();
    $this->actingAs(warga())->post("/pengajuan/{$other->code}/penilaian", ['rating' => 5])->assertNotFound();
    expect(SatisfactionSurvey::query()->count())->toBe(1);
});

it('bintang wajib dipilih dengan pesan bahasa Indonesia', function () {
    $request = completedRequest();
    $this->actingAs($request->user)->post("/pengajuan/{$request->code}/penilaian", ['comment' => 'x'])
        ->assertSessionHasErrors(['rating' => 'Pilih jumlah bintang terlebih dahulu.']);
    $this->actingAs($request->user)->post("/pengajuan/{$request->code}/penilaian", ['rating' => 9])
        ->assertSessionHasErrors('rating');
});

it('menghitung nilai IKM dan mutu pelayanan', function () {
    foreach ([5, 5, 4, 4, 3] as $rating) {
        $request = completedRequest();
        app(SatisfactionSurveyService::class)->submit($request, $request->user, $rating, $rating === 3 ? 'Antrean lama' : null);
    }

    $summary = app(SatisfactionSurveyService::class)->summary(now()->startOfMonth(), now()->endOfMonth());

    expect($summary['total'])->toBe(5)
        ->and($summary['average'])->toBe(4.2)
        ->and($summary['index'])->toBe(84.0)
        ->and($summary['grade']['letter'])->toBe('B')
        ->and($summary['distribution'])->toBe([5 => 2, 4 => 2, 3 => 1, 2 => 0, 1 => 0])
        ->and($summary['completed'])->toBe(5)
        ->and($summary['comments'])->toHaveCount(1);

    expect(SatisfactionSurveyService::grade(90)['letter'])->toBe('A')
        ->and(SatisfactionSurveyService::grade(70)['letter'])->toBe('C')
        ->and(SatisfactionSurveyService::grade(50)['letter'])->toBe('D');
});

it('halaman survei dapat dibuka semua staf', function () {
    $request = completedRequest();
    app(SatisfactionSurveyService::class)->submit($request, $request->user, 5, 'Mantap');

    foreach ([User::factory()->admin()->create(), User::factory()->operator()->create(), User::factory()->kades()->create()] as $staff) {
        $this->actingAs($staff)->get('/admin/survei-kepuasan')->assertOk()
            ->assertSee('Nilai IKM')->assertSee('Mantap')->assertSee('Mutu A');
    }

    $this->actingAs(User::factory()->admin()->create())->get('/admin/survei-kepuasan?periode='.now()->year)->assertOk()->assertSee('Tahun '.now()->year);
    $this->actingAs(User::factory()->admin()->create())->get('/admin/survei-kepuasan?periode=ngawur')->assertOk();
    $this->actingAs(warga())->get('/admin/survei-kepuasan')->assertForbidden();
});
