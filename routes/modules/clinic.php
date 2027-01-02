<?php

use App\Modules\Clinical\Controllers\ClinicController;
use App\Modules\Clinical\Controllers\HospitalAndBillingController;
use App\Modules\Clinical\Controllers\PatientClinicalController;
use Illuminate\Support\Facades\Route;

// Clinic & Outpatient Routes (Available to both Clinics and Hospitals)
Route::prefix('clinic')->name('clinic.')->middleware('business.type:clinic,hospital')->group(function () {
    Route::get('/dashboard', [ClinicController::class, 'dashboard'])->middleware('permission:clinic.view')->name('dashboard');

    // Doctors & Schedules
    Route::get('/doctors', [ClinicController::class, 'doctors'])->middleware('permission:clinic_doctors.view')->name('doctors.index');
    Route::post('/doctors', [ClinicController::class, 'storeDoctor'])->middleware('permission:clinic_doctors.create')->name('doctors.store');
    Route::put('/doctors/{doctor}', [ClinicController::class, 'updateDoctor'])->middleware('permission:clinic_doctors.edit')->name('doctors.update');
    Route::post('/doctors/{doctor}/schedules', [ClinicController::class, 'storeSchedule'])->middleware('permission:clinic_doctors.edit')->name('doctors.schedules.store');
    Route::delete('/doctors/{doctor}/schedules/{schedule}', [ClinicController::class, 'destroySchedule'])->middleware('permission:clinic_doctors.edit')->name('doctors.schedules.destroy');
    Route::post('/doctors/{doctor}/leaves', [ClinicController::class, 'storeLeave'])->middleware('permission:clinic_doctors.edit')->name('doctors.leaves.store');
    Route::delete('/doctors/{doctor}/leaves/{leave}', [ClinicController::class, 'destroyLeave'])->middleware('permission:clinic_doctors.edit')->name('doctors.leaves.destroy');

    // Patients & EMR
    Route::get('/patients', [PatientClinicalController::class, 'patients'])->middleware('permission:clinic_patients.view')->name('patients.index');
    Route::post('/patients', [PatientClinicalController::class, 'storePatient'])->middleware('permission:clinic_patients.create')->name('patients.store');
    Route::get('/patients/{patient}', [PatientClinicalController::class, 'showPatient'])->middleware('permission:clinic_patients.view')->name('patients.show');
    Route::put('/patients/{patient}', [PatientClinicalController::class, 'updatePatient'])->middleware('permission:clinic_patients.edit')->name('patients.update');
    Route::post('/patients/{patient}/allergies', [PatientClinicalController::class, 'addAllergy'])->middleware('permission:clinic_emr.create')->name('patients.allergies.store');
    Route::post('/patients/{patient}/histories', [PatientClinicalController::class, 'addHistory'])->middleware('permission:clinic_emr.create')->name('patients.histories.store');
    Route::post('/patients/{patient}/vitals', [PatientClinicalController::class, 'recordVitals'])->middleware('permission:clinic_emr.create')->name('patients.vitals.store');

    // Appointments & OPD Queue
    Route::get('/appointments', [PatientClinicalController::class, 'appointments'])->middleware('permission:clinic_appointments.view')->name('appointments.index');
    Route::get('/appointments/slots', [PatientClinicalController::class, 'availableSlots'])->middleware('permission:clinic_appointments.view')->name('appointments.slots');
    Route::post('/appointments', [PatientClinicalController::class, 'storeAppointment'])->middleware('permission:clinic_appointments.create')->name('appointments.store');
    Route::post('/appointments/{appointment}/status', [PatientClinicalController::class, 'updateAppointmentStatus'])->middleware('permission:clinic_appointments.edit')->name('appointments.status');
    Route::post('/appointments/{appointment}/consult', [PatientClinicalController::class, 'startConsultation'])->middleware('permission:clinic_emr.create')->name('appointments.consult');

    Route::get('/queue', [PatientClinicalController::class, 'queue'])->middleware('permission:clinic_appointments.view')->name('queue.index');
    Route::get('/queue/display', [PatientClinicalController::class, 'tokenDisplay'])->middleware('permission:clinic_appointments.view')->name('queue.display');

    // Consultation & Prescriptions
    Route::get('/consultations/{consultation}', [PatientClinicalController::class, 'showConsultation'])->middleware('permission:clinic_emr.view')->name('consultations.show');
    Route::put('/consultations/{consultation}', [PatientClinicalController::class, 'saveConsultation'])->middleware('permission:clinic_emr.edit')->name('consultations.update');

    Route::get('/prescriptions', [PatientClinicalController::class, 'prescriptions'])->middleware('permission:clinic_prescriptions.view')->name('prescriptions.index');
    Route::post('/prescriptions', [PatientClinicalController::class, 'storePrescription'])->middleware('permission:clinic_prescriptions.create')->name('prescriptions.store');
    Route::get('/prescriptions/{prescription}', [PatientClinicalController::class, 'showPrescription'])->middleware('permission:clinic_prescriptions.view')->name('prescriptions.show');
    Route::get('/medicines/lookup', [PatientClinicalController::class, 'medicineLookup'])->middleware('permission:clinic_prescriptions.view')->name('medicines.lookup');

    // Unified Billing
    Route::get('/billing', [HospitalAndBillingController::class, 'invoices'])->middleware('permission:clinic_billing.view')->name('billing.index');
    Route::post('/billing', [HospitalAndBillingController::class, 'storeInvoice'])->middleware('permission:clinic_billing.create')->name('billing.store');
    Route::get('/billing/{invoice}', [HospitalAndBillingController::class, 'showInvoice'])->middleware('permission:clinic_billing.view')->name('billing.show');
    Route::post('/billing/{invoice}/pay', [HospitalAndBillingController::class, 'recordPayment'])->middleware('permission:clinic_billing.create')->name('billing.pay');

    // Clinic Settings & Services
    Route::get('/settings', [ClinicController::class, 'settings'])->middleware('permission:clinic.view')->name('settings.index');
    Route::put('/settings', [ClinicController::class, 'updateSettings'])->middleware('permission:settings.manage_settings')->name('settings.update');
    Route::post('/services', [ClinicController::class, 'storeService'])->middleware('permission:settings.manage_settings')->name('services.store');
});
