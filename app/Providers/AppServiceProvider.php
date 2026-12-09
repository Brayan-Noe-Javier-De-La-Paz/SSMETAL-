<?php

namespace App\Providers;

use App\Database\RepositorioMigraciones;
use App\Models\User;
use App\Support\Ui\FiscalAlerts;
use App\Support\Ui\NavBadges;
use Illuminate\Database\MigrationServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(MigrationServiceProvider::class);
        $this->app->singleton(
            'migration.repository',
            fn ($app) => new RepositorioMigraciones($app['db'], 'migraciones'),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('components.ui.pagination');
        Paginator::defaultSimpleView('components.ui.pagination-simple');

        View::composer('components.nav.sidebar', function ($view): void {
            $view->with('navCounts', NavBadges::counts());
        });

        View::composer('components.nav.topbar', function ($view): void {
            /** @var User|null $user */
            $user = Auth::user();
            $alerts = $user?->canManage()
                ? FiscalAlerts::summary()
                : ['expired_count' => 0, 'soon_count' => 0, 'total_count' => 0, 'items' => collect()];
            $view->with('fiscalAlerts', $alerts);
        });
    }
}
