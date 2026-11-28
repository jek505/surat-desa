<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('staff.logs', [
            'logs' => ActivityLog::query()->with('user')
                ->when(trim((string) $request->query('q')), fn ($q, $s) => $q->where('description', 'like', "%{$s}%"))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}
