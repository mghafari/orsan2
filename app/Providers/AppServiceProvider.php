<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\Services\AiExtractors\BillExtractorManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Contracts\Sms\SmsSenderInterface::class,
            \App\Services\Sms\OtpSmsSender::class
        );
        $this->app->singleton(BillExtractorManager::class, function ($app) {
            return new BillExtractorManager($app);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
       // $user=User::find(1);

      //  Auth::login($user);
        //
    }
}
