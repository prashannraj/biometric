<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\OfficeSetting;
use Illuminate\Support\Facades\View;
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
        View::composer(['layouts.app', 'layouts.guest'], static function ($view): void {
            $view->with('officeSetting', OfficeSetting::current());
        });
    }
}
