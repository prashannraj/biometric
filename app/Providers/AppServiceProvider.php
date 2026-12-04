<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\OfficeSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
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

        // Super Admins and authorized Admins may manually adjust attendance and import CSV data.
        Gate::define('edit_attendance', static function (User $user): bool {
            return $user->hasAnyRole([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN]);
        });
    }
}
