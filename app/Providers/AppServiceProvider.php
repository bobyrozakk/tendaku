<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use App\Mail\Transport\ResendHttpTransport;
use App\Services\Finance\CommissionCalculator;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Resend\Client;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CommissionCalculator::class, fn (): CommissionCalculator => CommissionCalculator::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_contains(request()->getHost(), 'ngrok')) {
            URL::forceScheme('https');
        }

        $this->registerDevCommands();

        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layouts');

        $this->registerHttpMailTransports();

        VerifyEmail::createUrlUsing(function ($notifiable) {
            $relativeUrl = URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(120),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
                absolute: false,
            );

            return url($relativeUrl);
        });
    }

    /**
     * Daftarkan transport email berbasis HTTPS (Brevo & Resend) untuk environment
     * produksi seperti Render yang memblokir port SMTP keluar.
     */
    protected function registerHttpMailTransports(): void
    {
        Mail::extend('brevo', function (array $config = []): BrevoTransport {
            $key = (string) ($config['key'] ?? config('services.brevo.key', ''));
            $baseUrl = (string) ($config['base_url'] ?? config('services.brevo.base_url', 'https://api.brevo.com/v3'));

            return new BrevoTransport($key, $baseUrl);
        });

        if (! class_exists(Client::class)) {
            Mail::extend('resend', function (array $config = []): ResendHttpTransport {
                $key = (string) ($config['key'] ?? config('services.resend.key', ''));
                $baseUrl = (string) ($config['base_url'] ?? config('services.resend.base_url', 'https://api.resend.com'));

                return new ResendHttpTransport($key, $baseUrl);
            });
        }
    }

    /**
     * Jalankan scheduler bersama `composer run dev` supaya pengingat
     * pengembalian terkirim otomatis tanpa terminal tambahan.
     */
    protected function registerDevCommands(): void
    {
        if (! $this->app->runningInConsole() || $this->app->isProduction()) {
            return;
        }

        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
