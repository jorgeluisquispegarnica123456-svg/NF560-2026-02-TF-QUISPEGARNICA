<?php

namespace App\Providers;

use App\Models\Resena;
use App\Models\Reserva;
use App\Models\Tour;
use App\Policies\ResenaPolicy;
use App\Policies\ReservaPolicy;
use App\Policies\TourPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Tour::class, TourPolicy::class);
        Gate::policy(Reserva::class, ReservaPolicy::class);
        Gate::policy(Resena::class, ResenaPolicy::class);

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
