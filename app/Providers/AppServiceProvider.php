<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        // Cookie "ingat saya" ~10 tahun agar PWA dosen tidak perlu login ulang.
        Auth::guard('web')->setRememberDuration(60 * 24 * 365 * 10);
    }
}
