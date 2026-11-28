<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AccountStatus;
use App\Enums\LetterStatus;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = LetterRequest::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        $reminderDays = Setting::int('pickup_reminder_days');
        $notPickedUp = LetterRequest::query()->with(['letterType', 'user'])
            ->where('status', RequestStatus::Ready)
            ->whereHas('histories', fn ($q) => $q->where('to_status', RequestStatus::Ready)->where('created_at', '<=', now()->subDays($reminderDays)))
            ->get();

        return view('staff.dashboard', [
            'counts' => $counts,
            'pendingAccounts' => User::query()->where('role', Role::Warga)->where('status', AccountStatus::Pending)->count(),
            'kpi' => $this->kpi(),
            'charts' => ['trend' => $this->trend(), 'perType' => $this->perType()],
            'notPickedUp' => $notPickedUp,
            'reminderDays' => $reminderDays,
            'latest' => LetterRequest::query()->with('letterType')->where('status', RequestStatus::Submitted)->oldest()->take(5)->get(),
        ]);
    }

    /** Surat terbit bulan ini vs bulan lalu, dan rata-rata lama proses. */
    private function kpi(): array
    {
        $active = Letter::query()->where('status', LetterStatus::Active);
        $thisMonth = (clone $active)->whereBetween('issued_on', [now()->startOfMonth(), now()->endOfMonth()])->count();
        $lastMonth = (clone $active)->whereBetween('issued_on', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->count();

        // Lama proses = dari pengajuan masuk sampai surat ditandatangani (siap diambil), 90 hari terakhir.
        $durations = Letter::query()->with('letterRequest:id,created_at')
            ->whereNotNull('letter_request_id')->whereNotNull('signed_at')
            ->where('signed_at', '>=', now()->subDays(90))
            ->get()
            ->map(fn (Letter $l) => $l->letterRequest ? $l->letterRequest->created_at->diffInHours($l->signed_at) / 24 : null)
            ->filter(fn ($d) => $d !== null);

        return [
            'issued_this_month' => $thisMonth,
            'issued_delta' => $thisMonth - $lastMonth,
            'avg_days' => $durations->isEmpty() ? null : round($durations->avg(), 1),
            'avg_sample' => $durations->count(),
        ];
    }

    /** Pengajuan masuk dan surat terbit per bulan, 12 bulan terakhir. */
    private function trend(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $months = collect(range(0, 11))->map(fn ($i) => $start->copy()->addMonths($i));

        $submitted = LetterRequest::query()->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn (Carbon $d) => $d->format('Y-m'));
        $issued = Letter::query()->where('status', LetterStatus::Active)->where('issued_on', '>=', $start)->pluck('issued_on')
            ->countBy(fn (Carbon $d) => $d->format('Y-m'));

        return [
            'labels' => $months->map(fn (Carbon $m) => $m->translatedFormat('M y'))->all(),
            'submitted' => $months->map(fn (Carbon $m) => $submitted[$m->format('Y-m')] ?? 0)->all(),
            'issued' => $months->map(fn (Carbon $m) => $issued[$m->format('Y-m')] ?? 0)->all(),
        ];
    }

    /** Surat terbit per jenis sepanjang tahun ini, terbanyak di atas. */
    private function perType(): array
    {
        $rows = Letter::query()->where('status', LetterStatus::Active)->whereYear('issued_on', now()->year)
            ->select('letter_type_id', DB::raw('count(*) as total'))->groupBy('letter_type_id')
            ->pluck('total', 'letter_type_id');

        $types = LetterType::query()->whereIn('id', $rows->keys())->pluck('name', 'id');
        $sorted = $rows->sortDesc();

        return [
            'labels' => $sorted->keys()->map(fn ($id) => $types[$id] ?? '-')->values()->all(),
            'values' => $sorted->values()->map(fn ($v) => (int) $v)->all(),
        ];
    }
}
