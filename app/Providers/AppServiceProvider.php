<?php

namespace App\Providers;

use App\Services\Contacts\ContactLookupService;
use App\Services\WhatsApp\GowaClient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ContactLookupService::class);

        $this->app->bind(GowaClient::class, fn (): GowaClient => new GowaClient(
            baseUrl: (string) config('whatsapp.base_url'),
            basicAuth: config('whatsapp.basic_auth'),
            timeout: (int) config('whatsapp.timeout', 15),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureDevServer();
    }

    /**
     * Raise the PHP upload limits for the local dev server so screenshots and
     * documents above PHP's 2 MB default can be sent from the chat.
     */
    protected function configureDevServer(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        DevCommands::register(
            'php -d upload_max_filesize=16M -d post_max_size=24M artisan serve',
            'server',
        );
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
