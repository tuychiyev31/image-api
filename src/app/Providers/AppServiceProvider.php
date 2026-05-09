<?php

namespace App\Providers;

use App\Services\ImageService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            ImageService::class,
            ImageService::class
        );
    }

    public function boot(): void
    {
        //
    }
}
