<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Localization\LocalizedAlternates;
use App\Services\Localization\Localizer;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Localizer::class);
        $this->app->scoped(LocalizedAlternates::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
        $this->configureRateLimiting();
    }

    /**
     * Global abilities derived from the role hierarchy.
     *
     * @see ARCHITECTURE.md (Rôles et autorisations)
     */
    protected function configureGates(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->hasRole(UserRole::Moderator));
        Gate::define('moderate-content', fn (User $user): bool => $user->hasRole(UserRole::Moderator));
        Gate::define('manage-content', fn (User $user): bool => $user->hasRole(UserRole::Editor));
        Gate::define('manage-ai', fn (User $user): bool => $user->hasRole(UserRole::Editor));
        Gate::define('manage-users', fn (User $user): bool => $user->hasRole(UserRole::Admin));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Limits on member write actions (recipes, comments, ratings, favorites, follows).
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('community', fn (Request $request): Limit => Limit::perMinute(60)->by((string) ($request->user()->id ?? $request->ip())));
        RateLimiter::for('comments', fn (Request $request): Limit => Limit::perMinute(5)->by((string) ($request->user()->id ?? $request->ip())));
        RateLimiter::for('recipe-writes', fn (Request $request): Limit => Limit::perMinute(30)->by((string) ($request->user()->id ?? $request->ip())));
    }
}
