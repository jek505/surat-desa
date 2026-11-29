<?php

namespace App\Providers;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\LetterRequest;
use App\Models\User;
use App\Services\SystemStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Aplikasi ini sepenuhnya berbahasa Indonesia, apa pun isi APP_LOCALE di .env.
        app()->setLocale('id');
        Carbon::setLocale('id');

        // Angka di sidebar petugas dihitung sekali per halaman, di luar template.
        View::composer('components.layouts.staff', function ($view) {
            $user = auth()->user();
            $view->with('navCounts', [
                'requests' => LetterRequest::query()->where('status', RequestStatus::Submitted)->count(),
                'sign' => LetterRequest::query()->whereIn('status', [RequestStatus::Approved, RequestStatus::AwaitingSignature])->count(),
                'accounts' => User::query()->where('role', Role::Warga)->where('status', AccountStatus::Pending)->count(),
            ]);
            $view->with('systemProblem', $user?->hasRole(Role::Admin) ? app(SystemStatus::class)->hasProblem() : false);
        });
    }
}
