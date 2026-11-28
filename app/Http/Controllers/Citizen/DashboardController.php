<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('citizen.dashboard', [
            'user' => $user,
            'announcements' => Announcement::query()->visible()->take(3)->get(),
            'requests' => $user->letterRequests()->with(['letterType', 'letter'])->latest()->paginate(10),
        ]);
    }
}
