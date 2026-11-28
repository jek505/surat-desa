<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = LetterRequest::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        $reminderDays = Setting::int('pickup_reminder_days');
        $notPickedUp = LetterRequest::query()->with('letterType')
            ->where('status', RequestStatus::Ready)
            ->whereHas('histories', fn ($q) => $q->where('to_status', RequestStatus::Ready)->where('created_at', '<=', now()->subDays($reminderDays)))
            ->get();

        $perType = Letter::query()->where('status', 'active')->whereYear('issued_on', now()->year)
            ->select('letter_type_id', DB::raw('count(*) as total'))->groupBy('letter_type_id')
            ->with('letterType')->get();

        return view('staff.dashboard', [
            'counts' => $counts,
            'pendingAccounts' => User::query()->where('role', Role::Warga)->where('status', AccountStatus::Pending)->count(),
            'lettersThisMonth' => Letter::query()->where('status', 'active')->whereYear('issued_on', now()->year)->whereMonth('issued_on', now()->month)->count(),
            'notPickedUp' => $notPickedUp,
            'reminderDays' => $reminderDays,
            'perType' => $perType,
            'latest' => LetterRequest::query()->with('letterType')->where('status', RequestStatus::Submitted)->oldest()->take(5)->get(),
        ]);
    }
}
