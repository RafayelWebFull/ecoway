<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

final class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        $this->routes(function () {
            //Todo in development
            Route::group([
                'prefix' => '{locale}',
                'middleware' => ['locale'],
            ],
                function () {}
            );
            Route::middleware(['api', 'logout_if_blocked'])
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('api')
                ->prefix('api')
                ->name('super_admin')
                ->group(base_path('routes/roles/super_admin.php'));

            Route::middleware('api')
                ->prefix('api')
                ->name('partner')
                ->group(base_path('routes/roles/partner.php'));

            Route::middleware('api')
                ->prefix('api')
                ->name('delivery_support')
                ->group(base_path('routes/roles/delivery_account.php'));

            Route::middleware('api')
                ->prefix('api')
                ->name('branch_account')
                ->group(base_path('routes/roles/branch_account.php'));

            Route::middleware('api')
                ->prefix('api')
                ->name('warehouse_manager_account')
                ->group(base_path('routes/roles/warehouse_manager_account.php'));

            Route::middleware('api')
                ->prefix('api')
                ->name('same_routes')
                ->group(base_path('routes/roles/same_routes.php'));

            Route::middleware('api')
                ->prefix('auth')
                ->group(base_path('routes/auth.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            Route::middleware('api')
                ->group(base_path('routes/passport.php'));
        });
    }
}
