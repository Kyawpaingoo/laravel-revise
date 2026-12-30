<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\TwoC2PGateway;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn (): TwoC2PGateway => new TwoC2PGateway(
            merchantId: (string) config('services.twoc2p.merchant_id'),
            secretKey: (string) config('services.twoc2p.secret_key'),
            baseUrl: config()->string('services.twoc2p.base_url'),
            currency: config()->string('services.twoc2p.currency'),
            timezone: config()->string('services.twoc2p.timezone'),
            backendReturnUrl: config('services.twoc2p.backend_return_url'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureApiDocs();
        $this->configureLocalServer();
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

    /**
     * Define application-wide authorization gates.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());
    }

    /**
     * Publish the API docs to everyone and document the API as
     * authenticated with Sanctum bearer tokens.
     */
    protected function configureApiDocs(): void
    {
        Gate::define('viewApiDocs', fn (?User $user): bool => true);

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                $openApi->secure(SecurityScheme::http('bearer'));
            });
    }

    /**
     * Let `artisan serve` keep the temp directory variables. Without them, PHP
     * on Windows has no writable place for uploads and rejects every file.
     */
    protected function configureLocalServer(): void
    {
        ServeCommand::$passthroughVariables = array_values(array_unique([
            ...ServeCommand::$passthroughVariables,
            'TEMP',
            'TMP',
        ]));
    }
}
