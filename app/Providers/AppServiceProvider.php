<?php

namespace App\Providers;

use App\Services\Cumpleanos;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Una sola instancia por petición (la usan la barra superior y el inicio)
        $this->app->scoped(Cumpleanos::class);

        // No se usan tokens de API: no crear la tabla personal_access_tokens
        Sanctum::ignoreMigrations();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Notificaciones de cumpleaños en la barra superior
        View::composer('partials.header', function ($view) {
            $view->with('cumpleanos', auth()->check() ? app(Cumpleanos::class)->proximos(7) : collect());
        });
    }
}
