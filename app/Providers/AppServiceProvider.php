<?php

namespace App\Providers;

use App\Events\ResultsPublished;
use App\Listeners\NotifyStudentsOfResults;
use App\Services\Sms\AfricasTalkingSmsDriver;
use App\Services\Sms\LogSmsDriver;
use App\Services\Sms\SmsDriver;
use App\Services\Sms\SmsManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SmsManager::class, function ($app): SmsManager {
            $driver = match (config('sms.driver')) {
                'africastalking' => new AfricasTalkingSmsDriver(
                    username: (string) config('sms.africastalking.username'),
                    apiKey: (string) config('sms.africastalking.api_key'),
                    from: (string) config('sms.from'),
                ),
                default => new LogSmsDriver($app['log']->channel()),
            };

            return new SmsManager($driver);
        });

        // Convenience: also bind the interface so consumers can typehint SmsDriver.
        $this->app->bind(SmsDriver::class, SmsManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Event::listen(ResultsPublished::class, NotifyStudentsOfResults::class);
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
