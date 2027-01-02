<?php

use App\Modules\Clinical\Controllers\HospitalAndBillingController;
use Illuminate\Support\Facades\Route;

// Hospital-Only IPD, Ward, Bed, Admission & Nursing Routes
Route::prefix('hospital')->name('hospital.')->middleware('business.type:hospital')->group(function () {
    Route::get('/dashboard', [HospitalAndBillingController::class, 'hospitalDashboard'])->middleware('permission:hospital.view')->name('dashboard');

    Route::get('/departments', [HospitalAndBillingController::class, 'departments'])->middleware('permission:hospital_departments.view')->name('departments.index');
    Route::post('/departments', [HospitalAndBillingController::class, 'storeDepartment'])->middleware('permission:hospital_departments.create')->name('departments.store');
    Route::put('/departments/{department}', [HospitalAndBillingController::class, 'updateDepartment'])->middleware('permission:hospital_departments.edit')->name('departments.update');
    Route::delete('/departments/{department}', [HospitalAndBillingController::class, 'destroyDepartment'])->middleware('permission:hospital_departments.delete')->name('departments.destroy');

    Route::get('/wards', [HospitalAndBillingController::class, 'wards'])->middleware('permission:hospital_wards.view')->name('wards.index');
    Route::post('/wards', [HospitalAndBillingController::class, 'storeWard'])->middleware('permission:hospital_wards.create')->name('wards.store');
    Route::post('/wards/{ward}/beds', [HospitalAndBillingController::class, 'storeBed'])->middleware('permission:hospital_wards.create')->name('wards.beds.store');
    Route::post('/beds/{bed}/status', [HospitalAndBillingController::class, 'updateBedStatus'])->middleware('permission:hospital_wards.edit')->name('beds.status');

    Route::get('/admissions', [HospitalAndBillingController::class, 'admissions'])->middleware('permission:hospital_admissions.view')->name('admissions.index');
    Route::post('/admissions', [HospitalAndBillingController::class, 'storeAdmission'])->middleware('permission:hospital_admissions.create')->name('admissions.store');
    Route::get('/admissions/{admission}', [HospitalAndBillingController::class, 'showAdmission'])->middleware('permission:hospital_admissions.view')->name('admissions.show');
    Route::post('/admissions/{admission}/transfer', [HospitalAndBillingController::class, 'transferBed'])->middleware('permission:hospital_admissions.edit')->name('admissions.transfer');
    Route::post('/admissions/{admission}/discharge', [HospitalAndBillingController::class, 'discharge'])->middleware('permission:hospital_admissions.edit')->name('admissions.discharge');

    Route::post('/admissions/{admission}/nursing-notes', [HospitalAndBillingController::class, 'addNursingNote'])->middleware('permission:hospital_nursing.create')->name('admissions.nursing-notes.store');
    Route::post('/admissions/{admission}/medications', [HospitalAndBillingController::class, 'administerMedication'])->middleware('permission:hospital_nursing.create')->name('admissions.medications.store');
});
