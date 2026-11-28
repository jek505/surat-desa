<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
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
    }
}
