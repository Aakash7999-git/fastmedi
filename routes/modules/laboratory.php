<?php

use App\Modules\Laboratory\Controllers\LaboratoryController;
use Illuminate\Support\Facades\Route;

// Pathology & Diagnostic Laboratory Routes (also accessible by Hospitals running in-house labs)
Route::prefix('laboratory')->name('laboratory.')->middleware('business.type:pathology_lab,hospital')->group(function () {
    Route::get('/dashboard', [LaboratoryController::class, 'dashboard'])->middleware('permission:pathology.view')->name('dashboard');
    Route::get('/export/orders', [LaboratoryController::class, 'exportOrders'])->middleware('permission:lab_orders.view')->name('orders.export');

    Route::get('/catalogue', [LaboratoryController::class, 'catalogue'])->middleware('permission:lab_catalogue.view')->name('catalogue.index');
    Route::post('/catalogue/tests', [LaboratoryController::class, 'storeTest'])->middleware('permission:lab_catalogue.create')->name('catalogue.tests.store');
    Route::put('/catalogue/tests/{test}', [LaboratoryController::class, 'updateTest'])->middleware('permission:lab_catalogue.edit')->name('catalogue.tests.update');
    Route::post('/catalogue/tests/{test}/parameters', [LaboratoryController::class, 'storeParameter'])->middleware('permission:lab_catalogue.edit')->name('catalogue.parameters.store');
    Route::delete('/catalogue/tests/{test}/parameters/{parameter}', [LaboratoryController::class, 'destroyParameter'])->middleware('permission:lab_catalogue.edit')->name('catalogue.parameters.destroy');
    Route::post('/catalogue/packages', [LaboratoryController::class, 'storePackage'])->middleware('permission:lab_catalogue.create')->name('catalogue.packages.store');

    Route::get('/orders', [LaboratoryController::class, 'orders'])->middleware('permission:lab_orders.view')->name('orders.index');
    Route::post('/orders', [LaboratoryController::class, 'storeOrder'])->middleware('permission:lab_orders.create')->name('orders.store');
    Route::get('/orders/{order}', [LaboratoryController::class, 'showOrder'])->middleware('permission:lab_orders.view')->name('orders.show');
    Route::post('/orders/{order}/results', [LaboratoryController::class, 'saveResults'])->middleware('permission:lab_results.create')->name('orders.results.save');

    Route::get('/samples', [LaboratoryController::class, 'samples'])->middleware('permission:lab_samples.view')->name('samples.index');
    Route::post('/samples/{sample}/status', [LaboratoryController::class, 'updateSampleStatus'])->middleware('permission:lab_samples.edit')->name('samples.status');

    Route::get('/technician', [LaboratoryController::class, 'technician'])->middleware('permission:lab_results.view')->name('technician.index');

    Route::get('/approvals', [LaboratoryController::class, 'approvals'])->middleware('permission:lab_reports.view')->name('approvals.index');
    Route::post('/reports/{report}/approve', [LaboratoryController::class, 'approveReport'])->middleware('permission:lab_reports.approve')->name('reports.approve');
    Route::post('/reports/{report}/reject', [LaboratoryController::class, 'rejectReport'])->middleware('permission:lab_reports.approve')->name('reports.reject');
    Route::get('/reports/{report}', [LaboratoryController::class, 'viewReport'])->middleware('permission:lab_reports.view')->name('reports.show');

    Route::get('/home-collections', [LaboratoryController::class, 'homeCollections'])->middleware('permission:lab_home_collection.view')->name('home-collections.index');
    Route::post('/home-collections/{collection}', [LaboratoryController::class, 'updateHomeCollection'])->middleware('permission:lab_home_collection.edit')->name('home-collections.update');

    Route::get('/operations', [LaboratoryController::class, 'operations'])->middleware('permission:lab_inventory.view')->name('operations.index');
    Route::post('/operations/equipment', [LaboratoryController::class, 'storeEquipment'])->middleware('permission:lab_inventory.create')->name('operations.equipment.store');
    Route::post('/operations/qc', [LaboratoryController::class, 'storeQc'])->middleware('permission:lab_inventory.create')->name('operations.qc.store');
    Route::post('/operations/inventory', [LaboratoryController::class, 'storeInventoryItem'])->middleware('permission:lab_inventory.create')->name('operations.inventory.store');

    Route::get('/settings', [LaboratoryController::class, 'settings'])->middleware('permission:lab_settings.view')->name('settings.index');
    Route::put('/settings', [LaboratoryController::class, 'updateSettings'])->middleware('permission:lab_settings.manage_settings')->name('settings.update');
});
