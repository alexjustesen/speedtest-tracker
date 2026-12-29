<?php

use App\Http\Controllers\Api\V0\GetLatestController;
use App\Http\Middleware\LegacyApiBrownoutMiddleware;
use Illuminate\Support\Facades\Route;

/**
 * Health check route to ensure the API is up and running.
 */
Route::get('/healthcheck', function () {
    return response()->json([
        'message' => 'Speedtest Tracker is running!',
    ]);
})->name('healthcheck');

/**
 * This route provides backwards compatibility from https://github.com/henrywhitaker3/Speedtest-Tracker
 * for the Homepage (widget version 1), Organizr and Homer dashboards, which expect the
 * returned download and upload values in mbits.
 *
 * The route is browned out during the first 15 minutes of every hour (UTC) and will be
 * removed in a future release. Use /api/v1/results/latest with an API token instead.
 *
 * @deprecated
 */
Route::get('/speedtest/latest', GetLatestController::class)
    ->middleware(['accept-json', LegacyApiBrownoutMiddleware::class])
    ->name('speedtest.latest');

Route::middleware(['auth:sanctum', 'throttle:api', 'accept-json'])->group(function () {
    require __DIR__.'/api/v1/routes.php';
});
