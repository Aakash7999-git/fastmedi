<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/health', [ApiController::class, 'health']);
    Route::post('/auth/login', [ApiController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [ApiController::class, 'me']);
        Route::post('/auth/logout', [ApiController::class, 'logout']);
        Route::get('/tenant/branches', [ApiController::class, 'branches']);

        // Phase 4: Laboratory REST APIs (Sanctum + Tenant-Isolated)
        Route::prefix('laboratory')->group(function () {
            Route::get('/tests', [\App\Modules\Laboratory\Controllers\LabApiController::class, 'tests']);
            Route::get('/orders', [\App\Modules\Laboratory\Controllers\LabApiController::class, 'orders']);
            Route::get('/samples', [\App\Modules\Laboratory\Controllers\LabApiController::class, 'samples']);
            Route::get('/reports', [\App\Modules\Laboratory\Controllers\LabApiController::class, 'reports']);
        });
    });
});
