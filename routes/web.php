<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminOperationsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PayMongoController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/setup', [SetupController::class, 'create'])->middleware('throttle:10,1')->name('setup');
    Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:5,1')->name('setup.store');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/subscribers', [AdminController::class, 'subscribers'])->name('subscribers');
    Route::get('/plans', [AdminController::class, 'plans'])->name('plans');
    Route::get('/invoices', [AdminController::class, 'invoices'])->name('invoices');
    Route::get('/payments', [AdminOperationsController::class, 'payments'])->name('payments');
    Route::get('/inventory', [AdminOperationsController::class, 'inventory'])->name('inventory');
    Route::get('/pon', [AdminOperationsController::class, 'pon'])->name('pon');
    Route::get('/coverage', [AdminOperationsController::class, 'coverage'])->name('coverage');
    Route::get('/integrations', [AdminOperationsController::class, 'integrations'])->name('integrations');

    Route::middleware('operator')->group(function (): void {
        Route::post('/subscribers', [AdminController::class, 'storeSubscriber'])->name('subscribers.store');
        Route::patch('/subscribers/{subscriber}/plan', [AdminController::class, 'changeSubscriberPlan'])->name('subscribers.plan.update');
        Route::post('/subscribers/{subscriber}/suspend', [AdminController::class, 'suspend'])->name('subscribers.suspend');
        Route::post('/subscribers/{subscriber}/reconnect', [AdminController::class, 'reconnect'])->name('subscribers.reconnect');
        Route::post('/plans', [AdminController::class, 'storePlan'])->name('plans.store');
        Route::post('/invoices/run-billing', [AdminController::class, 'runBilling'])->name('invoices.run');
        Route::post('/invoices/{invoice}/payments', [AdminController::class, 'recordPayment'])->name('invoices.payments.store');
        Route::post('/inventory', [AdminOperationsController::class, 'storeInventory'])->name('inventory.store');
        Route::patch('/inventory/{item}', [AdminOperationsController::class, 'updateInventory'])->name('inventory.update');
        Route::post('/pon', [AdminOperationsController::class, 'storePon'])->name('pon.store');
        Route::post('/coverage', [AdminOperationsController::class, 'storeCoverage'])->name('coverage.store');
        Route::post('/integrations/semaphore/test', [AdminOperationsController::class, 'testSemaphore'])->name('integrations.semaphore.test');
        Route::post('/integrations/telegram/test', [AdminOperationsController::class, 'testTelegram'])->name('integrations.telegram.test');
    });

    Route::middleware('owner')->group(function (): void {
        Route::get('/staff', [AdminOperationsController::class, 'staff'])->name('staff');
        Route::post('/staff', [AdminOperationsController::class, 'storeStaff'])->name('staff.store');
        Route::get('/backups', [AdminOperationsController::class, 'backups'])->name('backups');
        Route::post('/backups', [AdminOperationsController::class, 'createBackup'])->name('backups.create');
        Route::post('/backups/restore', [AdminOperationsController::class, 'stageRestore'])->name('backups.restore');
        Route::get('/backups/{backup}/download', [AdminOperationsController::class, 'downloadBackup'])->name('backups.download');
    });
});

Route::middleware('auth')->prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/payments', [PortalController::class, 'payments'])->name('payments');
    Route::post('/notifications/{id}/read', [PortalController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/invoices/{invoice}/checkout', [PayMongoController::class, 'checkout'])->name('checkout');
});

Route::post('/webhooks/paymongo', [PayMongoController::class, 'webhook'])->name('webhooks.paymongo');
