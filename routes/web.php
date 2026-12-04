<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\IncomeController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MonthlyDueController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\MemberActivationController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\PaymentController as MemberPaymentController;
use App\Http\Controllers\Member\ProfileController;
use App\Http\Controllers\Member\ReceiptController;
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('member.dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/activate-member', [MemberActivationController::class, 'show'])->name('member.activate');
    Route::get('/activate-member/lookup', [MemberActivationController::class, 'lookup'])->name('member.activate.lookup');
    Route::post('/activate-member', [MemberActivationController::class, 'store'])->name('member.activate.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Gateway Server-to-Server Callbacks & IPN (CSRF-exempt in bootstrap/app.php)
Route::prefix('webhooks')->name('webhooks.')->group(function () {
    Route::match(['get', 'post'], '/sslcommerz/success', [PaymentWebhookController::class, 'sslcommerzSuccess'])->name('sslcommerz.success');
    Route::match(['get', 'post'], '/sslcommerz/fail', [PaymentWebhookController::class, 'sslcommerzFail'])->name('sslcommerz.fail');
    Route::match(['get', 'post'], '/sslcommerz/cancel', [PaymentWebhookController::class, 'sslcommerzCancel'])->name('sslcommerz.cancel');
    Route::post('/sslcommerz/ipn', [PaymentWebhookController::class, 'sslcommerzIpn'])->name('sslcommerz.ipn');

    Route::get('/bkash/callback', [PaymentWebhookController::class, 'bkashCallback'])->name('bkash.callback');
    Route::get('/nagad/callback', [PaymentWebhookController::class, 'nagadCallback'])->name('nagad.callback');
});

// Admin Panel Routes
Route::middleware(['auth', 'active.user', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('members', MemberController::class)->except(['destroy']);
        Route::post('members/{member}/toggle-status', [MemberController::class, 'toggleStatus'])->name('members.toggle-status');
        Route::post('members/{member}/reset-activation', [MemberController::class, 'resetActivation'])->name('members.reset-activation');

        Route::get('dues', [MonthlyDueController::class, 'index'])->name('dues.index');
        Route::post('dues/generate', [MonthlyDueController::class, 'generate'])->name('dues.generate');
        Route::post('dues/process-overdue', [MonthlyDueController::class, 'processOverdue'])->name('dues.process-overdue');
        Route::patch('dues/{due}/adjust', [MonthlyDueController::class, 'adjust'])->name('dues.adjust');

        Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/approve', [AdminPaymentController::class, 'approve'])->name('payments.approve');
        Route::post('payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');
        Route::get('payments/{payment}/receipt', [AdminPaymentController::class, 'receipt'])->name('payments.receipt');

        Route::get('incomes', [IncomeController::class, 'index'])->name('incomes.index');
        Route::post('incomes', [IncomeController::class, 'store'])->name('incomes.store');
        Route::put('incomes/{income}', [IncomeController::class, 'update'])->name('incomes.update');

        Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::put('expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{notificationLog}/retry', [NotificationController::class, 'retry'])->name('notifications.retry');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::put('settings/payment-methods/{paymentMethod}', [SettingController::class, 'updatePaymentMethod'])->name('settings.payment-methods.update');
    });

// Member Panel Routes
Route::middleware(['auth', 'active.user', 'role:member'])
    ->prefix('member')
    ->name('member.')
    ->group(function () {
        Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');

        Route::get('/payments', [MemberPaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/pay', [MemberPaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [MemberPaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}/receipt', [ReceiptController::class, 'download'])->name('payments.receipt');

        Route::get('/payments/{payment}/sandbox-checkout', [MemberPaymentController::class, 'sandboxCheckout'])->name('payments.sandbox-checkout');
        Route::post('/payments/{payment}/sandbox-complete', [MemberPaymentController::class, 'sandboxComplete'])->name('payments.sandbox-complete');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile/contact', [ProfileController::class, 'updateContact'])->name('profile.contact');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });
