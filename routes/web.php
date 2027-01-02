<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OnboardingDocumentController;
use App\Http\Controllers\Auth\RegisterBusinessController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Modules\ModuleDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\BranchController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\RoleController as OwnerRoleController;
use App\Http\Controllers\Owner\SettingsController as OwnerSettingsController;
use App\Http\Controllers\Owner\StaffController as OwnerStaffController;
use App\Http\Controllers\Owner\SubscriptionController as OwnerSubscriptionController;
use App\Http\Controllers\Pharmacy\DashboardController as PharmacyDashboardController;
use App\Http\Controllers\Pharmacy\FinanceReportSettingsController;
use App\Http\Controllers\Pharmacy\InventoryBatchController;
use App\Http\Controllers\Pharmacy\MedicineController;
use App\Http\Controllers\Pharmacy\PosSalesController;
use App\Http\Controllers\Pharmacy\PurchaseSupplierController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\SuperAdmin\AdministrationController;
use App\Http\Controllers\SuperAdmin\BusinessController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\SubscriptionController as SuperAdminSubscriptionController;
use App\Services\Auth\RedirectByRoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Landing & SEO Sitemap
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::post('/custom-plan-enquiry', [LandingController::class, 'submitCustomEnquiry'])
    ->middleware('throttle:6,1')
    ->name('custom-plan.enquiry');
Route::get('/sitemap.xml', function () {
    $urls = [route('home'), route('login'), route('register'), route('patient.register')];
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $url) {
        $xml .= '<url><loc>'.e($url).'</loc><changefreq>weekly</changefreq></url>';
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
// Public minimal report verification (no clinical values / no patient PII)
Route::get('/verify-report/{token}', [\App\Modules\Laboratory\Controllers\LaboratoryController::class, 'verifyPublic'])->name('laboratory.reports.verify');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::post('/login/quick', [LoginController::class, 'quickLogin'])->middleware('throttle:login')->name('login.quick');

    Route::get('/mfa/challenge', [LoginController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [LoginController::class, 'verifyMfaChallenge'])->middleware('throttle:otp')->name('mfa.verify');

    Route::get('/register', [RegisterBusinessController::class, 'create'])->name('register');
    Route::post('/register', [RegisterBusinessController::class, 'store'])->middleware('throttle:10,1');

    // Public Patient Self-Registration
    Route::get('/patient/register', [\App\Modules\PatientPortal\Controllers\PatientPortalController::class, 'showRegister'])->name('patient.register');
    Route::post('/patient/register', [\App\Modules\PatientPortal\Controllers\PatientPortalController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function (Request $request, RedirectByRoleService $redirector) {
        return redirect($redirector->routeFor($request->user()));
    })->name('dashboard');

    // Onboarding & Verification
    Route::get('/onboarding/status', [VerificationController::class, 'status'])->name('onboarding.status');
    Route::post('/onboarding/documents', [OnboardingDocumentController::class, 'store'])->name('onboarding.documents.store');
    Route::get('/email/verify', fn () => redirect()->route('onboarding.status'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resendEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::post('/onboarding/otp/send', [VerificationController::class, 'sendMobileOtp'])
        ->middleware('throttle:otp')
        ->name('onboarding.otp.send');
    Route::post('/onboarding/otp/verify', [VerificationController::class, 'verifyMobileOtp'])
        ->middleware('throttle:otp')
        ->name('onboarding.otp.verify');

    // Account Security & Notifications (all authenticated users)
    Route::get('/account/security', [AccountController::class, 'security'])->name('account.security');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/account/mfa/enable', [AccountController::class, 'enableMfa'])->name('account.mfa.enable');
    Route::delete('/account/mfa', [AccountController::class, 'disableMfa'])->name('account.mfa.disable');
    Route::delete('/account/sessions/{sessionId}', [AccountController::class, 'revokeSession'])->name('account.sessions.revoke');
    Route::delete('/account/sessions', [AccountController::class, 'revokeOtherSessions'])->name('account.sessions.revoke-others');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Phase 5: Complete Patient Portal & Online Healthcare Services
    require __DIR__.'/modules/patient.php';

    // Super Admin Exit Tenant Switch (must stay accessible while impersonating)
    Route::post('/super-admin/exit-switch', [BusinessController::class, 'exitSwitch'])
        ->middleware('super_admin')
        ->name('super-admin.exit-switch');

    // Super Admin Panel
    Route::prefix('super-admin')->name('super-admin.')->middleware('super_admin')->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        // Businesses
        Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/{tenant}', [BusinessController::class, 'show'])->name('businesses.show');
        Route::post('/businesses/{tenant}/approve', [BusinessController::class, 'approve'])->name('businesses.approve');
        Route::post('/businesses/{tenant}/reject', [BusinessController::class, 'reject'])->name('businesses.reject');
        Route::post('/businesses/{tenant}/suspend', [BusinessController::class, 'suspend'])->name('businesses.suspend');
        Route::post('/businesses/{tenant}/activate', [BusinessController::class, 'activate'])->name('businesses.activate');
        Route::post('/businesses/{tenant}/switch', [BusinessController::class, 'switchInto'])->name('businesses.switch');
        Route::post('/businesses/{tenant}/documents/{document}/review', [BusinessController::class, 'reviewDocument'])->name('businesses.documents.review');
        Route::get('/businesses/{tenant}/documents/{document}/download', [BusinessController::class, 'downloadDocument'])->name('businesses.documents.download');

        // Subscriptions & Payments
        Route::get('/subscriptions', [SuperAdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions/assign', [SuperAdminSubscriptionController::class, 'assign'])->name('subscriptions.assign');
        Route::get('/payments', [SuperAdminSubscriptionController::class, 'payments'])->name('payments.index');
        Route::post('/payments/{payment}/approve', [SuperAdminSubscriptionController::class, 'approvePayment'])->name('payments.approve');
        Route::post('/payments/{payment}/reject', [SuperAdminSubscriptionController::class, 'rejectPayment'])->name('payments.reject');

        // Plans
        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
        Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');

        // Users, Roles, Settings, Audit Logs
        Route::get('/users', [AdministrationController::class, 'users'])->name('users.index');
        Route::post('/users/{user}/toggle-status', [AdministrationController::class, 'toggleUserStatus'])->name('users.toggle-status');
        Route::get('/roles', [AdministrationController::class, 'roles'])->name('roles.index');
        Route::post('/roles', [AdministrationController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}/permissions', [AdministrationController::class, 'updateRolePermissions'])->name('roles.permissions.update');
        Route::get('/settings', [AdministrationController::class, 'settings'])->name('settings.index');
        Route::put('/settings', [AdministrationController::class, 'updateSettings'])->name('settings.update');
        Route::get('/audit-logs', [AdministrationController::class, 'auditLogs'])->name('audit-logs.index');
    });

    // Active Tenant Workspace (Owner, Staff, and Module Panels)
    Route::middleware('tenant.active')->group(function () {
        // Business Owner Panel
        Route::prefix('owner')->name('owner.')->group(function () {
            Route::get('/dashboard', [OwnerDashboardController::class, 'index'])
                ->middleware('permission:dashboard.view')
                ->name('dashboard');

            // Branches
            Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
            Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
            Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
            Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

            // Staff / Users
            Route::middleware('permission:users.view')->group(function () {
                Route::get('/staff', [OwnerStaffController::class, 'index'])->name('staff.index');
            });
            Route::post('/staff', [OwnerStaffController::class, 'store'])->middleware('permission:users.create')->name('staff.store');
            Route::post('/staff/{user}/toggle-status', [OwnerStaffController::class, 'toggleStatus'])->middleware('permission:users.edit')->name('staff.toggle-status');
            Route::put('/staff/{user}/role', [OwnerStaffController::class, 'updateRole'])->middleware('permission:users.edit')->name('staff.role.update');

            // Roles & Permissions
            Route::get('/roles', [OwnerRoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
            Route::post('/roles', [OwnerRoleController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
            Route::put('/roles/{role}/permissions', [OwnerRoleController::class, 'updatePermissions'])->middleware('permission:roles.edit')->name('roles.permissions.update');

            // Business Settings & Documents
            Route::get('/settings', [OwnerSettingsController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
            Route::put('/settings/profile', [OwnerSettingsController::class, 'updateProfile'])->middleware('permission:settings.manage_settings')->name('settings.profile.update');
            Route::put('/settings/branding', [OwnerSettingsController::class, 'updateBranding'])->middleware('permission:settings.manage_settings')->name('settings.branding.update');
            Route::put('/settings/preferences', [OwnerSettingsController::class, 'updatePreferences'])->middleware('permission:settings.manage_settings')->name('settings.preferences.update');
            Route::post('/settings/documents', [OwnerSettingsController::class, 'uploadDocument'])->middleware('permission:documents.create')->name('settings.documents.upload');
            Route::get('/settings/documents/{document}/download', [OwnerSettingsController::class, 'downloadDocument'])->name('settings.documents.download');
            Route::delete('/settings/documents/{document}', [OwnerSettingsController::class, 'deleteDocument'])->name('settings.documents.delete');

            // Subscription & Billing
            Route::get('/subscription', [OwnerSubscriptionController::class, 'index'])->middleware('permission:subscriptions.view')->name('subscription.index');
            Route::post('/subscription/payments', [OwnerSubscriptionController::class, 'submitPayment'])->middleware('permission:payments.create')->name('subscription.payments.store');
            Route::get('/subscription/payments/{payment}/invoice', [OwnerSubscriptionController::class, 'invoice'])->name('subscription.payments.invoice');
        });

        // Staff Panel
        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
        });

        // Healthcare Business-Type Module Panels (Foundation for Phases 2-8)
        Route::prefix('modules')->name('modules.')->group(function () {
            Route::get('/medical-store', [ModuleDashboardController::class, 'medicalStore'])
                ->middleware(['business.type:medical_store', 'permission:medical_store.view'])
                ->name('medical-store.dashboard');

            Route::get('/clinic', [ModuleDashboardController::class, 'clinic'])
                ->middleware(['business.type:clinic', 'permission:clinic.view'])
                ->name('clinic.dashboard');

            Route::get('/hospital', [ModuleDashboardController::class, 'hospital'])
                ->middleware(['business.type:hospital', 'permission:hospital.view'])
                ->name('hospital.dashboard');

            Route::get('/pathology', [ModuleDashboardController::class, 'pathology'])
                ->middleware(['business.type:pathology_lab', 'permission:pathology.view'])
                ->name('pathology.dashboard');
        });

        // Phase 2: Complete Medical Store & Pharmacy Management System
        Route::prefix('pharmacy')->name('pharmacy.')->middleware('business.type:medical_store')->group(function () {
            Route::get('/dashboard', [PharmacyDashboardController::class, 'index'])
                ->middleware('permission:medical_store.view')->name('dashboard');
            Route::get('/dashboard/export', [PharmacyDashboardController::class, 'exportSummary'])
                ->middleware('permission:pharmacy_reports.export')->name('dashboard.export');

            // Medicines
            Route::get('/medicines', [MedicineController::class, 'index'])
                ->middleware('permission:pharmacy_medicines.view')->name('medicines.index');
            Route::post('/medicines', [MedicineController::class, 'store'])
                ->middleware('permission:pharmacy_medicines.create')->name('medicines.store');
            Route::get('/medicines/export', [MedicineController::class, 'export'])
                ->middleware('permission:pharmacy_medicines.view')->name('medicines.export');
            Route::post('/medicines/import', [MedicineController::class, 'import'])
                ->middleware('permission:pharmacy_medicines.create')->name('medicines.import');
            Route::post('/medicines/categories', [MedicineController::class, 'storeCategory'])
                ->middleware('permission:pharmacy_medicines.create')->name('medicines.categories.store');
            Route::post('/medicines/manufacturers', [MedicineController::class, 'storeManufacturer'])
                ->middleware('permission:pharmacy_medicines.create')->name('medicines.manufacturers.store');
            Route::get('/medicines/{medicine}', [MedicineController::class, 'show'])
                ->middleware('permission:pharmacy_medicines.view')->name('medicines.show');
            Route::put('/medicines/{medicine}', [MedicineController::class, 'update'])
                ->middleware('permission:pharmacy_medicines.edit')->name('medicines.update');
            Route::delete('/medicines/{medicine}', [MedicineController::class, 'destroy'])
                ->middleware('permission:pharmacy_medicines.delete')->name('medicines.destroy');

            // Inventory, Batches, Expiry, Transfers, Barcodes
            Route::get('/inventory', [InventoryBatchController::class, 'inventory'])
                ->middleware('permission:pharmacy_inventory.view')->name('inventory.index');
            Route::post('/inventory/adjust', [InventoryBatchController::class, 'adjust'])
                ->middleware('permission:pharmacy_inventory.edit')->name('inventory.adjust');
            Route::get('/batches', [InventoryBatchController::class, 'batches'])
                ->middleware('permission:pharmacy_inventory.view')->name('batches.index');
            Route::post('/batches', [InventoryBatchController::class, 'storeBatch'])
                ->middleware('permission:pharmacy_inventory.create')->name('batches.store');
            Route::post('/batches/{batch}/status', [InventoryBatchController::class, 'updateBatchStatus'])
                ->middleware('permission:pharmacy_inventory.edit')->name('batches.status');
            Route::get('/expiry', [InventoryBatchController::class, 'expiry'])
                ->middleware('permission:pharmacy_inventory.view')->name('expiry.index');
            Route::get('/transfers', [InventoryBatchController::class, 'transfers'])
                ->middleware('permission:pharmacy_transfers.view')->name('transfers.index');
            Route::post('/transfers', [InventoryBatchController::class, 'storeTransfer'])
                ->middleware('permission:pharmacy_transfers.create')->name('transfers.store');
            Route::get('/barcodes', [InventoryBatchController::class, 'barcodes'])
                ->middleware('permission:pharmacy_inventory.view')->name('barcodes.index');
            Route::post('/barcodes', [InventoryBatchController::class, 'storeBarcode'])
                ->middleware('permission:pharmacy_inventory.create')->name('barcodes.store');

            // Suppliers & Purchases
            Route::get('/suppliers', [PurchaseSupplierController::class, 'suppliers'])
                ->middleware('permission:pharmacy_suppliers.view')->name('suppliers.index');
            Route::post('/suppliers', [PurchaseSupplierController::class, 'storeSupplier'])
                ->middleware('permission:pharmacy_suppliers.create')->name('suppliers.store');
            Route::get('/suppliers/{supplier}', [PurchaseSupplierController::class, 'showSupplier'])
                ->middleware('permission:pharmacy_suppliers.view')->name('suppliers.show');
            Route::put('/suppliers/{supplier}', [PurchaseSupplierController::class, 'updateSupplier'])
                ->middleware('permission:pharmacy_suppliers.edit')->name('suppliers.update');
            Route::delete('/suppliers/{supplier}', [PurchaseSupplierController::class, 'destroySupplier'])
                ->middleware('permission:pharmacy_suppliers.delete')->name('suppliers.destroy');
            Route::post('/suppliers/{supplier}/pay', [PurchaseSupplierController::class, 'paySupplier'])
                ->middleware('permission:pharmacy_suppliers.edit')->name('suppliers.pay');

            Route::get('/purchases', [PurchaseSupplierController::class, 'purchases'])
                ->middleware('permission:pharmacy_purchases.view')->name('purchases.index');
            Route::post('/purchases', [PurchaseSupplierController::class, 'storePurchase'])
                ->middleware('permission:pharmacy_purchases.create')->name('purchases.store');
            Route::post('/purchases/{purchase}/confirm', [PurchaseSupplierController::class, 'confirmPurchase'])
                ->middleware('permission:pharmacy_purchases.approve')->name('purchases.confirm');
            Route::post('/purchase-returns', [PurchaseSupplierController::class, 'storePurchaseReturn'])
                ->middleware('permission:pharmacy_returns.create')->name('purchase-returns.store');

            // POS, Sales, Returns & Customers
            Route::get('/pos', [PosSalesController::class, 'pos'])
                ->middleware('permission:pharmacy_pos.view')->name('pos.index');
            Route::get('/pos/search', [PosSalesController::class, 'searchMedicines'])
                ->middleware('permission:pharmacy_pos.view')->name('pos.search');
            Route::post('/pos/checkout', [PosSalesController::class, 'checkout'])
                ->middleware('permission:pharmacy_pos.create')->name('pos.checkout');

            Route::get('/sales', [PosSalesController::class, 'sales'])
                ->middleware('permission:pharmacy_sales.view')->name('sales.index');
            Route::get('/sales/{sale}/invoice', [PosSalesController::class, 'invoice'])
                ->middleware('permission:pharmacy_sales.view')->name('sales.invoice');
            Route::post('/sales/{sale}/cancel', [PosSalesController::class, 'cancelSale'])
                ->middleware('permission:pharmacy_sales.approve')->name('sales.cancel');
            Route::post('/sales/{sale}/return', [PosSalesController::class, 'storeSalesReturn'])
                ->middleware('permission:pharmacy_returns.create')->name('sales.return');

            Route::get('/returns', [PosSalesController::class, 'returns'])
                ->middleware('permission:pharmacy_returns.view')->name('returns.index');

            Route::get('/customers', [PosSalesController::class, 'customers'])
                ->middleware('permission:pharmacy_customers.view')->name('customers.index');
            Route::post('/customers', [PosSalesController::class, 'storeCustomer'])
                ->middleware('permission:pharmacy_customers.create')->name('customers.store');
            Route::get('/customers/{customer}', [PosSalesController::class, 'showCustomer'])
                ->middleware('permission:pharmacy_customers.view')->name('customers.show');
            Route::put('/customers/{customer}', [PosSalesController::class, 'updateCustomer'])
                ->middleware('permission:pharmacy_customers.edit')->name('customers.update');
            Route::delete('/customers/{customer}', [PosSalesController::class, 'destroyCustomer'])
                ->middleware('permission:pharmacy_customers.delete')->name('customers.destroy');
            Route::post('/customers/{customer}/collect', [PosSalesController::class, 'collectCustomerPayment'])
                ->middleware('permission:pharmacy_customers.edit')->name('customers.collect');

            // Finance, Reports & Settings
            Route::get('/finance', [FinanceReportSettingsController::class, 'finance'])
                ->middleware('permission:pharmacy_finance.view')->name('finance.index');
            Route::post('/finance/expenses', [FinanceReportSettingsController::class, 'storeExpense'])
                ->middleware('permission:pharmacy_finance.create')->name('finance.expenses.store');
            Route::post('/finance/expense-categories', [FinanceReportSettingsController::class, 'storeExpenseCategory'])
                ->middleware('permission:pharmacy_finance.create')->name('finance.categories.store');
            Route::post('/finance/registers/open', [FinanceReportSettingsController::class, 'openRegister'])
                ->middleware('permission:pharmacy_finance.create')->name('finance.registers.open');
            Route::post('/finance/registers/{register}/close', [FinanceReportSettingsController::class, 'closeRegister'])
                ->middleware('permission:pharmacy_finance.edit')->name('finance.registers.close');

            Route::get('/reports', [FinanceReportSettingsController::class, 'reports'])
                ->middleware('permission:pharmacy_reports.view')->name('reports.index');
            Route::get('/reports/export/{type}', [FinanceReportSettingsController::class, 'exportReport'])
                ->middleware('permission:pharmacy_reports.export')->name('reports.export');

            Route::get('/settings', [FinanceReportSettingsController::class, 'settings'])
                ->middleware('permission:pharmacy_settings.view')->name('settings.index');
            Route::put('/settings', [FinanceReportSettingsController::class, 'updateSettings'])
                ->middleware('permission:pharmacy_settings.manage_settings')->name('settings.update');
        });

        // Phase 3: Modular Clinic & Hospital Routes
        require __DIR__.'/modules/clinic.php';
        require __DIR__.'/modules/hospital.php';

        // Phase 4: Pathology & Diagnostic Laboratory Routes
        require __DIR__.'/modules/laboratory.php';

        // Phase 6: Finance, Accounting, Analytics & Automation Routes
        require __DIR__.'/modules/finance.php';
    });
});
