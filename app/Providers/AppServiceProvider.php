<?php

namespace App\Providers;

use App\Ai\ClaudeNextStepAdvisor;
use App\Ai\NextStepAdvisor;
use App\Models\User;
use App\Telephony\Ai\CallSummarizer;
use App\Telephony\Ai\ClaudeCallSummarizer;
use App\Telephony\Ai\SarvamTranscriber;
use App\Telephony\Ai\Transcriber;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Cloud telephony: speech-to-text and call summaries. Tests swap in fakes.
        $this->app->bind(Transcriber::class, SarvamTranscriber::class);
        $this->app->bind(CallSummarizer::class, ClaudeCallSummarizer::class);
        $this->app->bind(NextStepAdvisor::class, ClaudeNextStepAdvisor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->verifyLocalSignups();

        // Site work, contractors and site spending are a manager's job, not an agent's.
        Gate::define('manageConstruction', fn (User $user): bool => $user->canManageConstruction());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Behind an HTTPS proxy or tunnel the app itself is reached over plain HTTP;
        // links, redirects and asset URLs must still use the public https address.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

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
     * On a developer's machine no real email is sent, so new users are
     * marked as verified straight away. Never runs outside APP_ENV=local.
     */
    protected function verifyLocalSignups(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        Event::listen(Registered::class, function (Registered $event): void {
            if ($event->user instanceof MustVerifyEmail && ! $event->user->hasVerifiedEmail()) {
                $event->user->markEmailAsVerified();
            }
        });
    }
}
