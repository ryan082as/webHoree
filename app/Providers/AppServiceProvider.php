<?php

namespace App\Providers;

use App\Models\MenuPopuler;
use App\Models\UlasanKuliner;
use App\Models\UmkmGerai;
use App\Policies\GeraiPolicy;
use App\Policies\MenuPolicy;
use App\Policies\UlasanPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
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
        Model::shouldBeStrict(! $this->app->isProduction());

        Gate::policy(UmkmGerai::class, GeraiPolicy::class);
        Gate::policy(MenuPopuler::class, MenuPolicy::class);
        Gate::policy(UlasanKuliner::class, UlasanPolicy::class);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(20)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
    }
}
