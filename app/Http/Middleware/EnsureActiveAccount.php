<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isActive()) {
            return redirect()->route('citizen.dashboard')
                ->with('error', 'Akun Anda belum aktif. Tunggu aktivasi dari petugas desa.');
        }

        return $next($request);
    }
}
