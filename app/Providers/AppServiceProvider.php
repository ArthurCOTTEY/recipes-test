<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Providers\FakeAiProvider;
use App\Services\Ai\Providers\OpenAiProvider;
use App\Services\Localization\LocalizedAlternates;
use App\Services\Localization\Localizer;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        $this->app->bind(AiProvider::class, function (): AiProvider {
            if (config('ai.provider') !== 'openai') {
                return new FakeAiProvider;
            }

            /** @var array{api_key: string|null, base_url: string, text_model: string, image_model: string, timeout: int, image_quality: string} $openAi */
            $openAi = config('ai.openai');

            return new OpenAiProvider($openAi, (float) config('ai.budget.daily_usd'), (float) config('ai.budget.monthly_usd'));
        });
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

        Relation::morphMap(['recipe' => Recipe::class]);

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
        RateLimiter::for('ai', fn (Request $request): Limit => Limit::perMinute(10)->by((string) ($request->user()->id ?? $request->ip())));
    }
}
