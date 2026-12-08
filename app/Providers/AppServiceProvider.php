<?php

namespace App\Providers;

use App\Domain\Adaptive\Listeners\UpdateSkillStateAfterAttempt;
use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Providers\AnthropicProvider;
use App\Domain\AI\Providers\NullProvider;
use App\Domain\AI\Providers\OpenAICompatibleProvider;
use App\Domain\Exercise\Events\AttemptGraded;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        // The active AI provider is chosen by config (AI_PROVIDER); without keys the NullProvider is used.
        $this->app->singleton(AIProviderInterface::class, function () {
            $providers = config('ai.providers');

            return match (config('ai.provider')) {
                'anthropic' => new AnthropicProvider($providers['anthropic']),
                'openai' => new OpenAICompatibleProvider('openai', $providers['openai']),
                'deepseek' => new OpenAICompatibleProvider('deepseek', $providers['deepseek']),
                default => new NullProvider,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();

        Event::listen(AttemptGraded::class, UpdateSkillStateAfterAttempt::class);
    }

    /**
     * Role-based gates. Personal resources are protected by policies / ownership scoping instead.
     */
    protected function configureAuthorization(): void
    {
        foreach (['manage-invitations', 'manage-content', 'review-ai-content', 'view-global-ai-usage'] as $ability) {
            Gate::define($ability, fn (User $user): bool => $user->isStaff());
        }
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('training', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('sync', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('exports', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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
}
