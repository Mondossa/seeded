<?php

namespace App\Providers;

use App\Models\Tournament;
use App\Policies\TournamentPolicy;
use App\Models\TournamentMatch;
use App\Policies\MatchPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\TournamentRepositoryInterface::class,
            \App\Repositories\EloquentTournamentRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Tournament::class, TournamentPolicy::class);
        Gate::policy(TournamentMatch::class, MatchPolicy::class);
    }
}
