<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\SatisfactionSurvey;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Survei kepuasan masyarakat (IKM) sederhana: satu penilaian bintang 1–5
 * per pengajuan yang sudah selesai, ditambah saran opsional.
 *
 * Nilai IKM = rata-rata bintang × 20 (skala 0–100). Mutu pelayanan
 * mengikuti rentang Permenpan-RB No. 14 Tahun 2017.
 */
class SatisfactionSurveyService
{
    public function canRate(LetterRequest $request, User $user): bool
    {
        return $request->user_id === $user->id
            && $request->status === RequestStatus::Completed
            && ! $request->survey()->exists();
    }

    public function submit(LetterRequest $request, User $user, int $rating, ?string $comment): SatisfactionSurvey
    {
        if (! $this->canRate($request, $user)) {
            throw new InvalidArgumentException('Penilaian hanya bisa diberikan sekali untuk surat yang sudah selesai.');
        }

        $survey = $request->survey()->create([
            'letter_type_id' => $request->letter_type_id,
            'user_id' => $user->id,
            'rating' => max(1, min(5, $rating)),
            'comment' => filled($comment) ? trim($comment) : null,
        ]);

        ActivityLogger::log('survey.submitted', "Penilaian layanan {$request->code}: {$survey->rating} bintang", $request);

        return $survey;
    }

    /**
     * Rekap untuk periode tertentu.
     *
     * @return array{total: int, average: ?float, index: ?float, grade: ?array, distribution: array<int, int>, per_type: array, comments: Collection, completed: int}
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $surveys = SatisfactionSurvey::query()->whereBetween('created_at', [$from, $to])->get(['rating', 'letter_type_id']);
        $total = $surveys->count();
        $average = $total ? round($surveys->avg('rating'), 2) : null;
        $index = $average !== null ? round($average * 20, 2) : null;

        $distribution = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $distribution[$star] = $surveys->where('rating', $star)->count();
        }

        $types = LetterType::query()->whereIn('id', $surveys->pluck('letter_type_id')->unique())->pluck('name', 'id');
        $perType = $surveys->groupBy('letter_type_id')
            ->map(fn ($group, $id) => [
                'name' => $types[$id] ?? '-',
                'total' => $group->count(),
                'average' => round($group->avg('rating'), 2),
            ])
            ->sortByDesc('total')->values()->all();

        return [
            'total' => $total,
            'average' => $average,
            'index' => $index,
            'grade' => $index !== null ? self::grade($index) : null,
            'distribution' => $distribution,
            'per_type' => $perType,
            'completed' => LetterRequest::query()->where('status', RequestStatus::Completed)->whereBetween('completed_at', [$from, $to])->count(),
            'comments' => SatisfactionSurvey::query()->with('letterType')
                ->whereBetween('created_at', [$from, $to])->whereNotNull('comment')
                ->latest('created_at')->limit(30)->get(),
        ];
    }

    /** Mutu pelayanan menurut Permenpan-RB 14/2017 (nilai konversi 25–100). */
    public static function grade(float $index): array
    {
        return match (true) {
            $index >= 88.31 => ['letter' => 'A', 'label' => 'Sangat baik'],
            $index >= 76.61 => ['letter' => 'B', 'label' => 'Baik'],
            $index >= 65.00 => ['letter' => 'C', 'label' => 'Kurang baik'],
            default => ['letter' => 'D', 'label' => 'Tidak baik'],
        };
    }
}
