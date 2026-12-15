<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mencegah error "Specified key was too long" pada MySQL lama (utf8mb4).
        Schema::defaultStringLength(191);

        // Tampilan pagination memakai Bootstrap 5.
        Paginator::useBootstrapFive();
    }
}
