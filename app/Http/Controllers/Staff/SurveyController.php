<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\SatisfactionSurvey;
use App\Services\SatisfactionSurveyService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SurveyController extends Controller
{
    public function __invoke(Request $request, SatisfactionSurveyService $surveys): View
    {
        // Periode: bulan (YYYY-MM) atau tahun (YYYY). Bawaan: bulan ini.
        $period = (string) $request->query('periode', now()->format('Y-m'));

        if (preg_match('/^\d{4}$/', $period)) {
            $from = Carbon::create((int) $period)->startOfYear();
            $to = $from->copy()->endOfYear();
            $label = 'Tahun '.$period;
        } else {
            $from = rescue(fn () => Carbon::createFromFormat('Y-m', $period)->startOfMonth(), now()->startOfMonth(), false);
            $to = $from->copy()->endOfMonth();
            $period = $from->format('Y-m');
            $label = $from->translatedFormat('F Y');
        }

        $first = SatisfactionSurvey::query()->min('created_at');
        $start = $first ? Carbon::parse($first)->startOfMonth() : now()->startOfMonth();
        $months = collect();
        for ($m = now()->startOfMonth(); $m->gte($start); $m = $m->copy()->subMonth()) {
            $months->push($m->copy());
        }

        return view('staff.surveys', [
            'summary' => $surveys->summary($from, $to),
            'period' => $period,
            'label' => $label,
            'months' => $months,
            'years' => $months->map(fn ($m) => $m->year)->unique()->values(),
        ]);
    }
}
