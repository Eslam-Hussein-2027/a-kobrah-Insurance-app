<?php

namespace App\Providers;

use App\Services\Auth\Otp\OtpSender;
use App\Services\Auth\Otp\ResalaOtpSender;
use App\Services\Auth\Otp\TextMessageOtpSender;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\Resala\ResalaClient;
use App\Services\Sms\SmsSender;
use App\Services\Travel\EuroAssist\EuroAssistClient;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Plain texts are only logged for now (Resala sends free text through approved templates).
        $this->app->bind(SmsSender::class, LogSmsSender::class);

        $this->app->bind(ResalaClient::class, fn () => new ResalaClient(
            baseUrl: (string) config('insurance.sms.resala.base_url'),
            apiKey: config('insurance.sms.resala.api_key'),
            sender: config('insurance.sms.resala.sender') ?: null,
            serviceName: config('insurance.sms.resala.service_name') ?: null,
            test: (bool) config('insurance.sms.resala.test'),
            timeoutSeconds: (int) config('insurance.sms.resala.timeout_seconds'),
        ));

        // Insurance Supervisory Authority (LISA API). The JWT is cached in the default cache store.
        $this->app->singleton(LisaClient::class, fn ($app) => new LisaClient(
            baseUrl: (string) config('insurance.regulator.base_url'),
            apiKey: config('insurance.regulator.api_key') ?: null,
            cache: $app->make('cache.store'),
            timeoutSeconds: (int) config('insurance.regulator.timeout_seconds'),
            issueTimeoutSeconds: (int) config('insurance.regulator.issue_timeout_seconds'),
        ));

        // Euro Assist (travel policies). The login token is cached in the default cache store.
        $this->app->singleton(EuroAssistClient::class, fn ($app) => new EuroAssistClient(
            baseUrl: (string) config('insurance.euroassist.base_url'),
            username: config('insurance.euroassist.username') ?: null,
            password: config('insurance.euroassist.password') ?: null,
            cache: $app->make('cache.store'),
            timeoutSeconds: (int) config('insurance.euroassist.timeout_seconds'),
            policyPath: (string) config('insurance.euroassist.policy_path'),
            lookupsMinutes: (int) config('insurance.euroassist.lookups_minutes', 720),
            connectRetries: max(0, (int) config('insurance.euroassist.connect_retries', 2)),
        ));

        // Sign-up and password-reset codes.
        $this->app->bind(OtpSender::class, fn ($app) => match (config('insurance.sms.driver')) {
            'log' => new TextMessageOtpSender($app->make(SmsSender::class)),
            'resala' => new ResalaOtpSender($app->make(ResalaClient::class)),
            default => throw new InvalidArgumentException('Unsupported SMS driver: '.config('insurance.sms.driver')),
        });
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        // Fail loudly in development on N+1 queries and silently-dropped attributes.
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by('auth:'.$request->ip()));

        // Password guessing: per phone (a burst and a daily-ish cap) and per IP. Customer and staff
        // sign-in share it. (SMS codes are limited inside OtpService.)
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:phone:'.PhoneNumber::normalize((string) $request->input('phone'))),
            Limit::perHour(20)->by('login:phone-hour:'.PhoneNumber::normalize((string) $request->input('phone'))),
            Limit::perMinute(20)->by('login:ip:'.$request->ip()),
        ]);

        // Public, unauthenticated reads (catalog, company details) and signed file links.
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(120)->by('public:'.$request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by('webhook:'.$request->ip()));

        RateLimiter::for('qr-verification', fn (Request $request) => Limit::perMinute(60)->by('qr:'.$request->ip()));

        // Payment codes: a few tries per payment, so a code can't be guessed.
        RateLimiter::for('payment-otp', fn (Request $request) => Limit::perMinute(5)->by('payment-otp:'.$request->user()?->id.':'.$request->route('payment')));

        // Travel prices and policies (each may create a draft policy at Euro Assist).
        RateLimiter::for('travel-price', fn (Request $request) => [
            Limit::perMinute(10)->by('travel-price:'.($request->user()?->id ?: $request->ip())),
            Limit::perDay(100)->by('travel-price-day:'.($request->user()?->id ?: $request->ip())),
        ]);

        RateLimiter::for('policy-verification', fn (Request $request) => Limit::perMinute(10)->by('verify:'.$request->ip()));
    }
}
