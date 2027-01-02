<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/health', [ApiController::class, 'health']);
    Route::post('/auth/login', [ApiController::class, 'login'])->middleware('throttle:login');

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

        // Phase 5: Patient Portal REST APIs
        Route::prefix('patient')->group(function () {
            Route::get('/dashboard', [\App\Modules\PatientPortal\Controllers\PatientApiController::class, 'dashboard']);
            Route::get('/doctors', [\App\Modules\PatientPortal\Controllers\PatientApiController::class, 'doctors']);
            Route::get('/reports', [\App\Modules\PatientPortal\Controllers\PatientApiController::class, 'reports']);
            Route::get('/dependents', [\App\Modules\PatientPortal\Controllers\PatientApiController::class, 'dependents']);
            Route::get('/support', [\App\Modules\PatientPortal\Controllers\PatientApiController::class, 'support']);
        });

        // Phase 6: Finance, Accounting & Analytics REST APIs (Sanctum + Tenant-Isolated)
        Route::prefix('finance')->group(function () {
            Route::get('/overview', [\App\Modules\Finance\Controllers\FinanceApiController::class, 'overview']);
            Route::get('/trial-balance', [\App\Modules\Finance\Controllers\FinanceApiController::class, 'trialBalance']);
            Route::get('/profit-loss', [\App\Modules\Finance\Controllers\FinanceApiController::class, 'profitLoss']);
            Route::get('/analytics', [\App\Modules\Finance\Controllers\FinanceApiController::class, 'analytics']);
        });
    });
});
