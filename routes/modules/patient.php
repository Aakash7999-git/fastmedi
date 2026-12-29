<?php

use App\Modules\PatientPortal\Controllers\PatientPortalController;
use Illuminate\Support\Facades\Route;

// Authenticated Patient Portal Routes
Route::prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/discover', [PatientPortalController::class, 'discover'])->name('discover');
    Route::get('/appointments', [PatientPortalController::class, 'appointments'])->name('appointments.index');
    Route::post('/appointments', [PatientPortalController::class, 'bookAppointment'])->name('appointments.store');
    Route::post('/appointments/{id}/cancel', [PatientPortalController::class, 'cancelAppointment'])->name('appointments.cancel');

    Route::get('/prescriptions', [PatientPortalController::class, 'prescriptions'])->name('prescriptions.index');
    Route::get('/reports', [PatientPortalController::class, 'reports'])->name('reports.index');

    Route::get('/medicines', [PatientPortalController::class, 'medicines'])->name('medicines.index');
    Route::post('/medicines/order', [PatientPortalController::class, 'placeOrder'])->name('medicines.order');
    Route::post('/orders/{order}/cancel', [PatientPortalController::class, 'cancelOrder'])->name('orders.cancel');

    Route::get('/payments', [PatientPortalController::class, 'payments'])->name('payments.index');
    Route::get('/health-records', [PatientPortalController::class, 'healthRecords'])->name('health-records.index');

    Route::get('/dependents', [PatientPortalController::class, 'dependents'])->name('dependents.index');
    Route::post('/dependents', [PatientPortalController::class, 'storeDependent'])->name('dependents.store');
    Route::delete('/dependents/{dependent}', [PatientPortalController::class, 'destroyDependent'])->name('dependents.destroy');

    Route::get('/support', [PatientPortalController::class, 'support'])->name('support.index');
    Route::post('/support', [PatientPortalController::class, 'storeTicket'])->name('support.store');
    Route::post('/support/{ticket}/reply', [PatientPortalController::class, 'replyTicket'])->name('support.reply');

    Route::get('/profile', [PatientPortalController::class, 'profile'])->name('profile.index');
    Route::put('/profile', [PatientPortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/addresses', [PatientPortalController::class, 'storeAddress'])->name('profile.addresses.store');
});
