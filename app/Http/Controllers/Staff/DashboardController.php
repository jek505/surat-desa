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
use App\Services\SystemStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SystemStatus $system): View
    {
        $user = $request->user();
        $reminderDays = Setting::int('pickup_reminder_days');
        $notPickedUp = LetterRequest::query()->with(['letterType', 'user', 'histories'])
            ->where('status', RequestStatus::Ready)
            ->whereHas('histories', fn ($q) => $q->where('to_status', RequestStatus::Ready)->where('created_at', '<=', now()->subDays($reminderDays)))
            ->get();

        // Peringatan sistem paling penting (error lebih dulu daripada peringatan).
        $issue = collect($system->checks())->filter(fn ($c) => in_array($c['level'], ['error', 'warn'], true))
            ->sortBy(fn ($c) => $c['level'] === 'error' ? 0 : 1)->first();

        $common = [
            'kpi' => $this->kpi(),
            'notPickedUp' => $notPickedUp,
            'reminderDays' => $reminderDays,
            'issue' => $issue,
        ];

        if ($user->hasRole(Role::Operator)) {
            return view('staff.dashboard-operator', $common + ['tabs' => $this->workTabs($reminderDays)]);
        }

        $counts = LetterRequest::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $submitted = LetterRequest::query()->where('status', RequestStatus::Submitted);

        return view('staff.dashboard', $common + [
            'counts' => $counts,
            'oldSubmitted' => (clone $submitted)->where('created_at', '<=', now()->subDays(2))->count(),
            'pendingAccounts' => User::query()->where('role', Role::Warga)->where('status', AccountStatus::Pending)->count(),
            'trend' => $this->trend(),
            'perType' => $this->perType(),
        ]);
    }

    /** Daftar kerja operator per tab, dari yang paling lama menunggu. */
    private function workTabs(int $reminderDays): array
    {
        $req = fn (array $statuses) => LetterRequest::query()->with(['letterType', 'user', 'letter', 'histories'])
            ->whereIn('status', $statuses)->oldest('updated_at')->take(50)->get();

        return [
            'periksa' => ['label' => 'Perlu diperiksa', 'items' => $req([RequestStatus::Submitted]), 'aksi' => 'Periksa', 'merah' => 3],
            'akun' => ['label' => 'Akun baru', 'items' => User::query()->where('role', Role::Warga)->where('status', AccountStatus::Pending)->oldest()->take(50)->get(), 'aksi' => 'Aktivasi', 'merah' => 3],
            'ttd' => ['label' => 'Menunggu tanda tangan', 'items' => $req([RequestStatus::Approved, RequestStatus::AwaitingSignature]), 'aksi' => 'Cetak', 'merah' => 3],
            'siap' => ['label' => 'Siap diambil', 'items' => $req([RequestStatus::Ready]), 'aksi' => 'Serahkan', 'merah' => $reminderDays],
        ];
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

    /** Surat terbit per bulan, 12 bulan terakhir. */
    private function trend(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $issued = Letter::query()->where('status', LetterStatus::Active)->where('issued_on', '>=', $start)->pluck('issued_on')
            ->countBy(fn (Carbon $d) => $d->format('Y-m'));

        return collect(range(0, 11))->map(fn ($i) => $start->copy()->addMonths($i))
            ->map(fn (Carbon $m) => ['label' => $m->translatedFormat('M'), 'nama' => $m->translatedFormat('F Y'), 'n' => (int) ($issued[$m->format('Y-m')] ?? 0)])
            ->all();
    }

    /** Surat terbit per jenis pada bulan ini, terbanyak di atas. */
    private function perType(): array
    {
        $rows = Letter::query()->where('status', LetterStatus::Active)
            ->whereBetween('issued_on', [now()->startOfMonth(), now()->endOfMonth()])
            ->select('letter_type_id', DB::raw('count(*) as total'))->groupBy('letter_type_id')
            ->pluck('total', 'letter_type_id')->sortDesc();
        $types = LetterType::query()->whereIn('id', $rows->keys())->pluck('name', 'id');

        return $rows->map(fn ($n, $id) => ['nama' => Str::after($types[$id] ?? '-', 'Surat '), 'n' => (int) $n])->values()->all();
    }
}
