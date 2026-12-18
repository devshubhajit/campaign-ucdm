<?php

namespace App\Providers;

use App\Models\FactSheetEntry;
use App\Models\MeetingResolution;
use App\Models\PendingTask;
use App\Models\ProgressReportEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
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
        Carbon::setLocale(config('app.locale', 'en'));

        Carbon::serializeUsing(function (Carbon $date) {
            return $date->timezone(config('app.timezone'))->toIso8601String();
        });

        Route::bind('factSheet', function (string $value) {
            return FactSheetEntry::query()->whereKey($value)->firstOrFail();
        });

        Route::bind('progressReport', function (string $value) {
            return ProgressReportEntry::query()->whereKey($value)->firstOrFail();
        });

        Route::bind('meetingResolution', function (string $value) {
            return MeetingResolution::query()->whereKey($value)->firstOrFail();
        });

        Route::bind('pendingTask', function (string $value) {
            return PendingTask::query()->whereKey($value)->firstOrFail();
        });

        Route::bind('grievance', function (string $value) {
            return \App\Models\PublicGrievance::query()->whereKey($value)->firstOrFail();
        });
    }
}
