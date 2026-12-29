<?php

use App\Modules\Finance\Controllers\AccountingController;
use App\Modules\Finance\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('finance')->name('finance.')->group(function () {
    Route::get('/dashboard', [FinanceController::class, 'dashboard'])
        ->middleware('permission:finance_dashboard.view')->name('dashboard');
    Route::post('/sync-ledger', [FinanceController::class, 'syncLedger'])
        ->middleware('permission:finance_accounting.create')->name('sync-ledger');

    // Expenses & Approvals
    Route::get('/expenses', [FinanceController::class, 'expenses'])
        ->middleware('permission:finance_expenses.view')->name('expenses.index');
    Route::post('/expenses', [FinanceController::class, 'storeExpense'])
        ->middleware('permission:finance_expenses.create')->name('expenses.store');
    Route::post('/expenses/{expense}/{action}', [FinanceController::class, 'transitionExpense'])
        ->middleware('permission:finance_expenses.view')->name('expenses.transition');

    // Cash, Bank & Reconciliation
    Route::get('/banking', [FinanceController::class, 'banking'])
        ->middleware('permission:finance_banking.view')->name('banking.index');
    Route::post('/banking/accounts', [FinanceController::class, 'storeBankAccount'])
        ->middleware('permission:finance_banking.create')->name('banking.accounts.store');
    Route::post('/banking/transactions', [FinanceController::class, 'storeBankTransaction'])
        ->middleware('permission:finance_banking.create')->name('banking.transactions.store');
    Route::post('/banking/transactions/{transaction}/reconcile', [FinanceController::class, 'reconcileBankTransaction'])
        ->middleware('permission:finance_banking.approve')->name('banking.transactions.reconcile');

    // Receivables & Payables Ageing
    Route::get('/receivables-payables', [FinanceController::class, 'receivablesPayables'])
        ->middleware('permission:finance_dashboard.view')->name('rp.index');

    // GST & Tax Management
    Route::get('/tax', [FinanceController::class, 'tax'])
        ->middleware('permission:finance_tax.view')->name('tax.index');
    Route::post('/tax', [FinanceController::class, 'storeTaxConfig'])
        ->middleware('permission:finance_tax.create')->name('tax.store');

    // Analytics & Exports
    Route::get('/analytics', [FinanceController::class, 'analytics'])
        ->middleware('permission:finance_analytics.view')->name('analytics.index');
    Route::get('/exports/{type}', [FinanceController::class, 'exportCsv'])
        ->middleware('permission:finance_reports.export')->name('exports.csv');

    // Automation & Logs
    Route::get('/automation', [FinanceController::class, 'automation'])
        ->middleware('permission:finance_automation.view')->name('automation.index');
    Route::post('/automation/rules', [FinanceController::class, 'storeAutomationRule'])
        ->middleware('permission:finance_automation.create')->name('automation.rules.store');
    Route::post('/automation/rules/{rule}/toggle', [FinanceController::class, 'toggleAutomationRule'])
        ->middleware('permission:finance_automation.edit')->name('automation.rules.toggle');
    Route::post('/automation/run', [FinanceController::class, 'runAutomation'])
        ->middleware('permission:finance_automation.create')->name('automation.run');
});

Route::prefix('accounting')->name('accounting.')->group(function () {
    Route::get('/accounts', [AccountingController::class, 'accounts'])
        ->middleware('permission:finance_accounting.view')->name('accounts.index');
    Route::post('/accounts', [AccountingController::class, 'storeAccount'])
        ->middleware('permission:finance_accounting.create')->name('accounts.store');
    Route::post('/periods/{period}/close', [AccountingController::class, 'closePeriod'])
        ->middleware('permission:finance_accounting.manage_settings')->name('periods.close');

    Route::get('/journals', [AccountingController::class, 'journals'])
        ->middleware('permission:finance_accounting.view')->name('journals.index');
    Route::post('/journals', [AccountingController::class, 'storeJournal'])
        ->middleware('permission:finance_accounting.create')->name('journals.store');
    Route::post('/journals/{entry}/post', [AccountingController::class, 'postJournal'])
        ->middleware('permission:finance_accounting.approve')->name('journals.post');
    Route::post('/journals/{entry}/reverse', [AccountingController::class, 'reverseJournal'])
        ->middleware('permission:finance_accounting.approve')->name('journals.reverse');

    Route::get('/ledger', [AccountingController::class, 'ledger'])
        ->middleware('permission:finance_accounting.view')->name('ledger.index');
    Route::get('/statements', [AccountingController::class, 'statements'])
        ->middleware('permission:finance_reports.view')->name('statements.index');
});
