<?php

namespace App\Providers;

use App\Services\RecaptchaVerifier;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(RecaptchaVerifier::class, function ($app) {
            return new RecaptchaVerifier(
                $app['config']->get('services.recaptcha.secret'),
                (float) $app['config']->get('services.recaptcha.min_score', 0.7)
            );
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
