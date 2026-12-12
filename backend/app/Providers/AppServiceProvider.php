<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(fn ($user, string $token): string => rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/').'/reset-password/'.$token.'?email='.urlencode($user->getEmailForPasswordReset()));
    }
}
