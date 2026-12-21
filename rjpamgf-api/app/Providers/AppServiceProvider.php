<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Formulaires publics : 5 envois par minute et 30 par jour par adresse IP
        RateLimiter::for('forms', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perDay(30)->by($request->ip()),
        ]);

        // Mesure d'audience : de quoi naviguer vite, pas de quoi gonfler les chiffres
        RateLimiter::for('stats', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        // Connexion à l'administration : 5 essais par minute
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by($request->ip().'|'.$request->input('email')));

        Paginator::defaultView('admin.pagination');
    }
}
