<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Password;
use App\Http\Controllers\{
    Auth\AuthController,
    Auth\UserController,
    ProductController,
    OrderController,
    DashboardController,
    NotificationController,
    CustomerGroupController,
    Api\CustomerCommunicationController,
    Api\CustomerNoteController,
    MeasurementController,
    AccountController,
    Auth\GoogleController,
    FinancialController,
    SuperAdminController,
    CompanyController,
    SuperAdminAiProviderController,
    AiMeasurementController
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;



// 🌐 Public Landing Page
Route::get('/', [App\Http\Controllers\LandingController::class, 'index'])->name('landing');
Route::post('/trial-signup', [App\Http\Controllers\LandingController::class, 'trialSignup'])->name('trial.signup');

// 📄 Legal Pages
Route::get('/privacy-policy', [App\Http\Controllers\LegalController::class, 'privacy'])->name('privacy');
Route::get('/terms-of-service', [App\Http\Controllers\LegalController::class, 'terms'])->name('terms');
Route::get('/legal-notice', [App\Http\Controllers\LegalController::class, 'legal'])->name('legal');
Route::get('/cookie-policy', [App\Http\Controllers\LegalController::class, 'cookies'])->name('cookies');
Route::get('/contact', [App\Http\Controllers\LegalController::class, 'contact'])->name('contact');
Route::post('/contact', [App\Http\Controllers\LegalController::class, 'submitContact'])->name('contact.submit');

// 🟢 Guest Routes (unauthenticated)
Route::middleware('guest')->group(function () {
    Route::get('/login', fn() => view('auth.login'))->name('login.view');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register.view');
    Route::post('/register', [AuthController::class, 'register'])->name('register');

    Route::get('/register-business', [AuthController::class, 'showBusinessRegister'])->name('register.business.view');
    Route::post('/register-business', [AuthController::class, 'registerBusiness'])->name('register.business')->middleware('throttle:3,1'); // 3 attempts per minute
    Route::post('/login', [AuthController::class, 'login'])->name('login')->middleware('throttle:5,1'); // 5 attempts per minute
    // Removed insecure /resetpassword and /resetpasswordpost (no token/OTP verification)
    // Use token-based /forgot-password and /reset-password/{token} instead
    Route::get('auth/google', [GoogleController::class, 'redirect'])->name('google.login');
    Route::get('auth/google/callback', [GoogleController::class, 'callback']);
// Handle sending reset link
    Route::post('/forgot-password', function (Request $request) {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with(['status' => __($status), 'active_tab' => 'email'])
            : back()->withErrors(['email' => __($status), 'active_tab' => 'email']);
    })->name('password.email');

    // Show actual reset password form
    // Route::get('/reset-password/{token}', function ($token) {
    //     return view('auth.reset-password', ['token' => $token]);
    // })->name('password.reset');
    Route::get('/reset-password/{token}', function ($token, Request $request) {
    // Pass both the token and the email query parameter to the view
    return view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email') // Get the 'email' from the query string
    ]);
})->name('password.reset');
    // Handle password reset submission
Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:6|confirmed',
    ]);
    
    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password)
            ])->save();
        }
    );

    if ($status === Password::PASSWORD_RESET) {
        // Find the user and log them in
        $user = User::where('email', $request->email)->first();
        Auth::login($user);

        // Then, return the redirect response
        return redirect()->route('dashboard.index')->with('status', __($status));
    }

    // If the status is not PASSWORD_RESET, return the back with errors
    return back()->withErrors(['email' => [__($status)]]);
    // return back()->withErrors($status);
})->name('password.update');
});
// Route::prefix('btms')->middleware(['web', 'check.auth'])->group(function () {
//     Route::post('/api/fcm-token', [UserController::class, 'updateFcmToken'])
//         ->name('api.fcm.token');
// });


// 🔐 Authenticated Routes (no active company required)
Route::middleware(['check.auth'])->group(function () {
    // Logout (must be POST for CSRF safety)
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Company switch (checks membership or super admin; syncs active role)
    Route::post('/company/switch/{company}', [CompanyController::class, 'switch'])->name('company.switch');

    // Company picker — shown when user has multiple active companies
    Route::get('/company/picker', function () {
        $user = auth()->user();
        $companies = $user->companies()->where('companies.is_active', true)->get();
        return view('company.picker', compact('companies'));
    })->name('company.picker');
});

// 🔐 Authenticated + Active Company Routes
Route::middleware(['check.auth', 'company.active'])->group(function () {
    // ─── Self-service (any authenticated user of active company) ───

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    // FCM token
    Route::post('api/fcm-token', [NotificationController::class, 'updateToken'])->name('fcm.token.update');

    // My profile (own profile only — UserPolicy enforces)
    Route::prefix('my-profile')->group(function () {
        Route::get('/{user}', [UserController::class, 'showProfile'])->name('profile.show');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('profile.edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('profile.update');
    });

    // Notifications (own notifications — controller enforces ownership)
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('notifications');
        Route::get('/read/{id}', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read_all');
        Route::get('/api/get', [NotificationController::class, 'getNotificationsApi'])->name('notifications.api.get');
        Route::post('/mark-as-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark_as_read');
    });

    // Customer self-service order submission (customer role only — controller enforces)
    Route::get('/orders/customer-create', [OrderController::class, 'customerCreate'])->name('orders.customer.create');
    Route::post('/orders/customer-store', [OrderController::class, 'customerStore'])->name('orders.customer.store');

    // Order viewing (scoped by controller: customers see own, tailors see assigned, staff/admin see company)
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    // Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');

    Route::get('/orders/{order}/print', [OrderController::class, 'print'])->name('orders.print');
    Route::get('/orders/measurements/{user}', [OrderController::class, 'loadPreviousMeasurements'])
        ->missing(fn() => response()->json(['error' => 'User not found'], 404));
    Route::get('/orders/measurements/{user}/all', [OrderController::class, 'getAllPreviousMeasurements'])
        ->name('orders.measurements.all')
        ->missing(fn() => response()->json(['error' => 'User not found'], 404));

    // Order status updates (role-scoped by controller)
    Route::post('/orders/{order}/updatestatus', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::post('/orders/{order}/assign', [OrderController::class, 'assignOrder'])->name('orders.assign');

    // Self-attendance (staff/tailor/artisan — controller enforces)
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/self', [App\Http\Controllers\AttendanceController::class, 'selfAttendance'])->name('self');
        Route::post('/self-store', [App\Http\Controllers\AttendanceController::class, 'selfStore'])->name('self.store');
    });

    // Own payslip (admin for any, staff/tailor/artisan for own — controller enforces)
    Route::get('/payroll/payslip/{id}', [App\Http\Controllers\PayrollController::class, 'payslip'])->name('payslip');

    // Ledgers (self, or admin/staff of same company — controller enforces)
    Route::get('/users/{user}/ledger', [UserController::class, 'showLedger'])->name('users.ledger');
    Route::get('/users/{user}/ledger/print', [UserController::class, 'printLedger'])->name('users.ledger.print');

    // Sync (role-scoped by controller)
    Route::get('/api/sync-all', [App\Http\Controllers\Api\SyncController::class, 'syncAll'])->name('sync.all');

    // ─── Staff + Admin (role.staff) ───
    Route::middleware(['role.staff'])->group(function () {
        // Customer creation from Order → Add Customer modal (role forced to 'customer')
        Route::post('/customer', [UserController::class, 'storeCustomer'])->name('customers.store.simple');

        // Order management
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders/store', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::post('/orders/{order}/update', [OrderController::class, 'update'])->name('orders.update');
        Route::post('/orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
        Route::post('/orders/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');
        Route::get('/orders/{order}/items', [OrderController::class, 'getItems']);
        Route::post('/orders/{order}/partial-delivery', [OrderController::class, 'markPartialDelivery']);
        Route::post('/orders/{order}/mark-delivered', [OrderController::class, 'markFullyDelivered']);

        // Products (read for order creation)
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');

        // Measurements (read for order creation)
        Route::get('/measurements', [MeasurementController::class, 'index'])->name('measurements.index');

        // Customer communications (company-scoped + CustomerCommunicationPolicy)
        Route::prefix('customers/{customer}/communications')->group(function () {
            Route::get('/', [CustomerCommunicationController::class, 'index'])->name('customers.communications.index');
            Route::post('/', [CustomerCommunicationController::class, 'store'])->name('customers.communications.store');
            Route::put('/{communication}', [CustomerCommunicationController::class, 'update'])->name('customers.communications.update');
            Route::delete('/{communication}', [CustomerCommunicationController::class, 'destroy'])->name('customers.communications.destroy');
        });

        // WhatsApp (staff/admin only)
        Route::prefix('whatsapp')->group(function () {
            Route::post('/send', [App\Http\Controllers\Api\WhatsAppController::class, 'send'])->name('whatsapp.send');
            Route::post('/send-template', [App\Http\Controllers\Api\WhatsAppController::class, 'sendTemplate'])->name('whatsapp.send-template');
            Route::get('/phone-number-info', [App\Http\Controllers\Api\WhatsAppController::class, 'phoneNumberInfo'])->name('whatsapp.phone-number-info');
            Route::get('/message-status/{messageId}', [App\Http\Controllers\Api\WhatsAppController::class, 'messageStatus'])->name('whatsapp.message-status');
        });
    });

    // ─── Company Admin only (role.admin) ───
    Route::middleware(['role.admin'])->group(function () {
        // 🏢 Company Settings
        Route::get('/company/settings', [CompanyController::class, 'edit'])->name('company.edit');
        Route::put('/company/settings', [CompanyController::class, 'update'])->name('company.update');

        // User management (scoped to active company — UserPolicy enforces)
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('users.index');
            Route::get('/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/', [UserController::class, 'store'])->name('users.store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('users.destroy');
            Route::post('/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
            Route::delete('/{user}/force-delete', [UserController::class, 'forceDelete'])->name('users.forceDelete');
        });

        // Products (write)
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products/store', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::post('/products/{product}/update', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::post('/products/{product}/designs/delete', [ProductController::class, 'deleteDesigns'])->name('products.designs.delete');

        // Measurements (write)
        Route::get('/measurements/create', [MeasurementController::class, 'create'])->name('measurements.create');
        Route::post('/measurements', [MeasurementController::class, 'store'])->name('measurements.store');
        Route::get('/measurements/{measurement}/edit', [MeasurementController::class, 'edit'])->name('measurements.edit');
        Route::put('/measurements/{measurement}', [MeasurementController::class, 'update'])->name('measurements.update');
        Route::delete('/measurements/{measurement}', [MeasurementController::class, 'destroy'])->name('measurements.destroy');

        // Customer groups
        Route::resource('customer_groups', CustomerGroupController::class);

        // Order delete
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        // Accounts & Transactions
        Route::prefix('accounts')->group(function () {
            Route::get('/', [AccountController::class, 'index'])->name('accounts.index');
            Route::get('/transactions', [AccountController::class, 'transactionHistory'])->name('accounts.transactions');
            Route::get('/create', [AccountController::class, 'createTransaction'])->name('accounts.create');
            Route::post('/store', [AccountController::class, 'storeTransaction'])->name('accounts.store');
            Route::get('/outstanding/{customer}', [AccountController::class, 'getOutstandingFromCustomer']);
            Route::get('/transactions/{transaction}/edit', [AccountController::class, 'editTransaction'])->name('transactions.edit');
            Route::put('/transactions/{transaction}', [AccountController::class, 'updateTransaction'])->name('transactions.update');
            Route::delete('/transactions/{transaction}', [AccountController::class, 'destroy'])->name('transactions.destroy');
            Route::get('/customers/outstanding', [AccountController::class, 'customersWithOutstanding'])
                        ->name('accounts.customerwithoutsanding');
        });

        // Financial Module (Phase 3)
        Route::prefix('financial')->group(function () {
            Route::get('/', [FinancialController::class, 'index'])->name('financial.index');
            Route::get('/ledger/{account}', [FinancialController::class, 'ledger'])->name('financial.ledger');
            
            // Account CRUD
            Route::get('/accounts/create', [FinancialController::class, 'createAccount'])->name('financial.accounts.create');
            Route::post('/accounts', [FinancialController::class, 'storeAccount'])->name('financial.accounts.store');
            Route::get('/accounts/{account}/edit', [FinancialController::class, 'editAccount'])->name('financial.accounts.edit');
            Route::put('/accounts/{account}', [FinancialController::class, 'updateAccount'])->name('financial.accounts.update');
            Route::delete('/accounts/{account}', [FinancialController::class, 'destroyAccount'])->name('financial.accounts.destroy');
            
            Route::get('/journal-entries', [FinancialController::class, 'journalEntries'])->name('financial.journal_entries.index');
            Route::get('/journal-entries/create', [FinancialController::class, 'createJournalEntry'])->name('financial.journal_entries.create');
            Route::post('/journal-entries', [FinancialController::class, 'storeJournalEntry'])->name('financial.journal_entries.store');
            Route::get('/journal-entries/{entry}/edit', [FinancialController::class, 'editJournalEntry'])->name('financial.journal_entries.edit');
            Route::put('/journal-entries/{entry}', [FinancialController::class, 'updateJournalEntry'])->name('financial.journal_entries.update');
            Route::delete('/journal-entries/{entry}', [FinancialController::class, 'destroyJournalEntry'])->name('financial.journal_entries.destroy');

            Route::get('/transactions', [FinancialController::class, 'transactions'])->name('financial.transactions');
            
            Route::get('/receipts/create', [FinancialController::class, 'createReceipt'])->name('financial.receipts.create');
            Route::post('/receipts', [FinancialController::class, 'storeReceipt'])->name('financial.receipts.store');
            Route::get('/receipts/{entry}/edit', [FinancialController::class, 'editReceipt'])->name('financial.receipts.edit');
            Route::put('/receipts/{entry}', [FinancialController::class, 'updateReceipt'])->name('financial.receipts.update');
            
            Route::get('/payments/create', [FinancialController::class, 'createPayment'])->name('financial.payments.create');
            Route::post('/payments', [FinancialController::class, 'storePayment'])->name('financial.payments.store');
            Route::get('/payments/{entry}/edit', [FinancialController::class, 'editPayment'])->name('financial.payments.edit');
            Route::put('/payments/{entry}', [FinancialController::class, 'updatePayment'])->name('financial.payments.update');


            Route::get('/salary-payment', [FinancialController::class, 'paySalaryForm'])->name('financial.salary_payment.form');
            Route::post('/salary-payment', [FinancialController::class, 'paySalary'])->name('financial.salary_payment.store');
        });

        // Attendance (write)
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [App\Http\Controllers\AttendanceController::class, 'index'])->name('index');
            Route::post('/store', [App\Http\Controllers\AttendanceController::class, 'store'])->name('store');
            Route::post('/bulk', [App\Http\Controllers\AttendanceController::class, 'bulkStore'])->name('bulk');
            Route::post('/bulk-month', [App\Http\Controllers\AttendanceController::class, 'bulkMonthStore'])->name('bulk.month');
        });

        // Payroll (write)
        Route::prefix('payroll')->name('payroll.')->group(function () {
            Route::get('/', [App\Http\Controllers\PayrollController::class, 'index'])->name('index');
            Route::post('/update-salary', [App\Http\Controllers\PayrollController::class, 'updateSalary'])->name('updateSalary');
            Route::post('/post', [App\Http\Controllers\PayrollController::class, 'postSalary'])->name('post');
            Route::delete('/delete/{id}', [App\Http\Controllers\PayrollController::class, 'deletePostedSalary'])->name('delete');
        });

        // Reporting Routes (admin only)
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [App\Http\Controllers\ReportController::class, 'index'])->name('index');
            Route::get('/attendance', [App\Http\Controllers\ReportController::class, 'attendanceReport'])->name('attendance');
            Route::get('/outstanding-orders', [App\Http\Controllers\ReportController::class, 'outstandingOrders'])->name('outstanding_orders');
            Route::get('/customer-balances', [App\Http\Controllers\ReportController::class, 'customerBalances'])->name('customer_balances');
            Route::get('/staff-details', [App\Http\Controllers\ReportController::class, 'staffDetails'])->name('staff_details');
            Route::get('/customer-details', [App\Http\Controllers\ReportController::class, 'customerDetails'])->name('customer_details');
            Route::get('/profit-loss', [App\Http\Controllers\ReportController::class, 'profitLoss'])->name('profit_loss');
            Route::get('/day-book', [App\Http\Controllers\ReportController::class, 'dayBook'])->name('day_book');
            Route::get('/trial-balance', [App\Http\Controllers\ReportController::class, 'trialBalance'])->name('trial_balance');
            Route::get('/balance-sheet', [App\Http\Controllers\ReportController::class, 'balanceSheet'])->name('balance_sheet');
        });

        // 🤖 AI / ML Model Integration Routes
        Route::prefix('ai-ml')->name('ai_ml.')->group(function () {
            Route::get('/', [App\Http\Controllers\AiModelIntegrationController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\AiModelIntegrationController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\AiModelIntegrationController::class, 'store'])->name('store');
            Route::get('/{aiModelTest}', [App\Http\Controllers\AiModelIntegrationController::class, 'show'])->name('show');
            Route::delete('/{aiModelTest}', [App\Http\Controllers\AiModelIntegrationController::class, 'destroy'])->name('destroy');
            Route::post('/{aiModelTest}/rerun', [App\Http\Controllers\AiModelIntegrationController::class, 'rerun'])->name('rerun');
        });

        // 📏 AI Measurement Analysis Routes (upload images, get measurements)
        Route::prefix('ai-measurement')->name('ai_measurement.')->group(function () {
            Route::get('/', [AiMeasurementController::class, 'index'])->name('index');
            Route::get('/create', [AiMeasurementController::class, 'create'])->name('create');
            Route::post('/', [AiMeasurementController::class, 'store'])->name('store');
            Route::get('/{aiMeasurementAnalysis}', [AiMeasurementController::class, 'show'])->name('show');
            Route::post('/{aiMeasurementAnalysis}/approve', [AiMeasurementController::class, 'approve'])->name('approve');
            Route::delete('/{aiMeasurementAnalysis}', [AiMeasurementController::class, 'destroy'])->name('destroy');
        });

        // 💳 Subscription & Payment Routes (admin only)
        Route::prefix('subscription')->name('subscription.')->group(function () {
            Route::get('/', [App\Http\Controllers\SubscriptionController::class, 'dashboard'])->name('dashboard');
            Route::get('/upgrade', [App\Http\Controllers\SubscriptionController::class, 'upgrade'])->name('upgrade');
            Route::post('/toggle-auto-renew', [App\Http\Controllers\SubscriptionController::class, 'toggleAutoRenew'])->name('toggle-auto-renew');
            Route::post('/cancel', [App\Http\Controllers\SubscriptionController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('payment')->name('payment.')->group(function () {
            Route::post('/initiate', [App\Http\Controllers\PaymentController::class, 'initiate'])->name('initiate');
            Route::get('/success/{invoice}', [App\Http\Controllers\PaymentController::class, 'success'])->name('success');
            Route::get('/callback', [App\Http\Controllers\PaymentController::class, 'callback'])->name('callback');
            Route::get('/invoice/{invoice}/download', [App\Http\Controllers\PaymentController::class, 'downloadInvoice'])->name('invoice.download');
        });
    });
});

// 👑 Super Admin Routes (outside company.active — super admins may not have a company)
Route::middleware(['super.admin'])->prefix('super-admin')->name('super_admin.')->group(function () {
    Route::get('/', [SuperAdminController::class, 'index'])->name('index');
    Route::get('/bi-dashboard', [App\Http\Controllers\SuperAdminReportController::class, 'biDashboard'])->name('bi_dashboard');
    Route::get('/company/create', [SuperAdminController::class, 'create'])->name('create');
    Route::post('/company', [SuperAdminController::class, 'store'])->name('store');
    Route::get('/company/{company}', [SuperAdminController::class, 'show'])->name('show');
    Route::get('/company/{company}/edit', [SuperAdminController::class, 'edit'])->name('edit');
    Route::put('/company/{company}', [SuperAdminController::class, 'update'])->name('update');
    Route::delete('/company/{company}', [SuperAdminController::class, 'destroy'])->name('destroy');
    Route::post('/company/{company}/toggle-status', [SuperAdminController::class, 'toggleStatus'])->name('toggle_status');
    
    // Payment Settings
    Route::get('/settings/payment', [App\Http\Controllers\SuperAdminSettingsController::class, 'paymentSettings'])->name('settings.payment');
    Route::post('/settings/payment', [App\Http\Controllers\SuperAdminSettingsController::class, 'updatePaymentSettings'])->name('settings.payment.update');

    // AI Providers (super admin)
    Route::prefix('ai-providers')->name('ai_providers.')->group(function () {
        Route::get('/', [SuperAdminAiProviderController::class, 'index'])->name('index');
        Route::get('/create', [SuperAdminAiProviderController::class, 'create'])->name('create');
        Route::post('/', [SuperAdminAiProviderController::class, 'store'])->name('store');
        Route::get('/{aiProvider}/edit', [SuperAdminAiProviderController::class, 'edit'])->name('edit');
        Route::put('/{aiProvider}', [SuperAdminAiProviderController::class, 'update'])->name('update');
        Route::delete('/{aiProvider}', [SuperAdminAiProviderController::class, 'destroy'])->name('destroy');
        Route::post('/{aiProvider}/toggle-status', [SuperAdminAiProviderController::class, 'toggleStatus'])->name('toggle_status');
        Route::post('/fetch-models', [SuperAdminAiProviderController::class, 'fetchModels'])->name('fetch_models');
    });

    // Plan Management
    Route::resource('plans', App\Http\Controllers\SubscriptionPlanController::class);
    Route::post('plans/{plan}/toggle', [App\Http\Controllers\SubscriptionPlanController::class, 'toggleStatus'])->name('plans.toggle');
    
    // Company Management
    Route::get('/companies', [SuperAdminController::class, 'companyIndex'])->name('companies.index');
    Route::get('/logs', [SuperAdminController::class, 'logs'])->name('logs');
    Route::post('/logs/clear', [SuperAdminController::class, 'clearLogs'])->name('logs.clear');
});

// Payment webhook — public, CSRF-exempt, signature-verified (external Razorpay callbacks)
Route::prefix('payment')->name('payment.')->group(function () {
    Route::post('/webhook', [App\Http\Controllers\PaymentController::class, 'webhook'])->name('webhook');
});

// Health Check Endpoint (publicly accessible for monitoring)
Route::get('/health', function () {
    $dbConnected = false;
    $cacheWorking = false;
    
    try {
        DB::connection()->getPdo();
        $dbConnected = true;
    } catch (\Exception $e) {
        \Log::error('Health check: Database connection failed', ['error' => $e->getMessage()]);
    }
    
    try {
        Cache::put('health_check', true, 60);
        $cacheWorking = Cache::get('health_check');
    } catch (\Exception $e) {
        \Log::error('Health check: Cache failed', ['error' => $e->getMessage()]);
    }
    
    $healthy = $dbConnected && $cacheWorking;
    
    return response()->json([
        'status' => $healthy ? 'healthy' : 'degraded',
        'timestamp' => now()->toISOString(),
        'checks' => [
            'database' => $dbConnected ? 'connected' : 'disconnected',
            'cache' => $cacheWorking ? 'working' : 'failed',
        ]
    ], $healthy ? 200 : 503);
})->name('health.check');
