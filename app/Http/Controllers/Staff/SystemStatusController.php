<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\SystemStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SystemStatusController extends Controller
{
    public function __invoke(SystemStatus $status): View
    {
        Cache::forget('suratdesa:status_bermasalah');

        return view('staff.system', ['checks' => $status->checks(), 'checkedAt' => now()]);
    }
}
