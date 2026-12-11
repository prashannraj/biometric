<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\OfficeSetting;
use App\Models\User;
use App\Support\BikramSambat;
use Illuminate\Support\Facades\Blade;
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
        Blade::directive('bsDate', static function (string $expression): string {
            return '<?php echo e('.BikramSambat::class.'::formatBsDate('.$expression.') ?? \'\'); ?>';
        });

        Blade::directive('bsDateTime', static function (string $expression): string {
            return '<?php echo e('.BikramSambat::class.'::formatBsDateTime('.$expression.') ?? \'\'); ?>';
        });

        View::composer(['layouts.app', 'layouts.guest'], static function ($view): void {
            $view->with('officeSetting', OfficeSetting::current());
        });

        // Only Super Admins may manually adjust attendance and import CSV data.
        Gate::define('edit_attendance', static function (User $user): bool {
            return $user->hasAnyRole([User::ROLE_SUPER_ADMIN]);
        });
    }
}
