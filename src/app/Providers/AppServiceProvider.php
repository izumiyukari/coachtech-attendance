<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * ヘッダー表示用の共通データ
     *
     * @return void
     */
    public function boot()
    {
        View::composer('layouts.app', function ($view) {

            $isDone = false;

            if (Auth::check() && Auth::user()->role === \App\Models\User::ROLE_USER) {
                $todayRecord = Auth::user()
                    ->attendances()
                    ->whereDate('date', today())
                    ->first();
                $isDone = $todayRecord && $todayRecord->clock_out;
            }

            $view->with('isDone', $isDone);
        });
    }
}
