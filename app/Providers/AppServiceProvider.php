<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        $this->usePretendDate();
    }

    /**
     * APP_FAKE_DATE=2026-12-15 in .env: act as if today is that day, keeping the real time of
     * day so the clock still moves (queue times, "called at" and so on stay in order).
     * Only when APP_ENV=local: never on the live site, and never in the automated tests
     * (they run as "testing" and set their own dates).
     */
    private function usePretendDate(): void
    {
        $date = config('app.fake_date');
        if (! $date || ! $this->app->environment('local')) {
            return;
        }

        try {
            $day = Carbon::createFromFormat('!Y-m-d', $date, config('app.timezone'));
        } catch (Throwable) {
            return; // not a YYYY-MM-DD date: use the real date
        }
        if (! $day) {
            return;
        }

        $real = Carbon::now(config('app.timezone'));
        Carbon::setTestNow($day->setTime($real->hour, $real->minute, $real->second));
    }
}
