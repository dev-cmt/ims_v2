<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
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
        require_once base_path('app/Helpers/Helpers.php');
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        DB::listen(function ($query) {
            if ($query->time > 700) {
                \Log::warning('Slow Query', [
                    'url' => request()->url(),
                    'sql' => $query->sql,
                    'time' => $query->time
                ]);
            }
        });
    }
}
