<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivationController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminOtpChallengeController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CategoryImportController;
use App\Http\Controllers\Admin\CycleController;
use App\Http\Controllers\Admin\CycleSimulationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DispatchController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\PlanImportController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SiteContentController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\TwoFactorChallengeController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BuyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\EmailPreferenceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Member\DownlineController;
use App\Http\Controllers\Member\InviteController;
use App\Http\Controllers\Member\OrderController as MemberOrderController;
use App\Http\Controllers\Member\PlanController as MemberPlanController;
use App\Http\Controllers\Member\ReportController as MemberReportController;
use App\Http\Controllers\Member\WalletController;
use App\Http\Controllers\MemberDashboardController;
use App\Http\Middleware\AuditAdminActions;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:contact');
Route::get('/buy/{plan}', [BuyController::class, 'start'])->name('buy.start');

// Links inside emails. Both are signed, so they only work for the exact link that was sent (and the invoice one expires).
Route::get('/invoice/{order}/shared', [InvoiceController::class, 'shared'])->whereNumber('order')->middleware('signed')->name('invoice.shared');
Route::get('/email/unsubscribe/{member}', [EmailPreferenceController::class, 'unsubscribe'])->middleware('signed')->name('email.unsubscribe');

Route::middleware('guest:member')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.send');
    Route::get('/register/verify', [RegisterController::class, 'verifyForm'])->name('register.verify');
    Route::post('/register/verify', [RegisterController::class, 'verify'])->name('register.verify.submit');
    Route::post('/register/resend', [RegisterController::class, 'resend'])->name('register.resend');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.send');
    Route::get('/login/verify', [LoginController::class, 'verifyForm'])->name('login.verify');
    Route::post('/login/verify', [LoginController::class, 'verify'])->name('login.verify.submit');
    Route::post('/login/resend', [LoginController::class, 'resend'])->name('login.resend');
});

Route::middleware('auth:member')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    // Buying comes first: the plans and the member's own orders (to pay them) are open to everyone signed in.
    Route::get('/plans', [MemberPlanController::class, 'index'])->name('member.plans.index');
    Route::post('/plans/{plan}/buy', [MemberPlanController::class, 'buy'])->name('member.plans.buy');

    Route::get('/orders', [MemberOrderController::class, 'index'])->name('member.orders.index');
    Route::get('/orders/{order}/pay', [MemberOrderController::class, 'pay'])->name('member.orders.pay');
    Route::get('/orders/{order}/invoice', [InvoiceController::class, 'member'])->name('member.orders.invoice');
    Route::get('/orders/{order}/credit-note', [CreditNoteController::class, 'member'])->name('member.orders.credit-note');
    Route::post('/orders/{order}/invoice/email', [InvoiceController::class, 'email'])->middleware('throttle:invoice-email')->name('member.orders.invoice.email');
    Route::post('/orders/{order}/pay', [MemberOrderController::class, 'submitPayment'])->name('member.orders.submit-payment');
    Route::post('/orders/{order}/razorpay-order', [MemberOrderController::class, 'razorpayOrder'])->name('member.orders.razorpay-order');
    Route::post('/orders/{order}/razorpay-callback', [MemberOrderController::class, 'razorpayCallback'])->name('member.orders.razorpay-callback');

    // Everything below opens only after the member's first payment is approved.
    Route::middleware('member.bought')->group(function () {
        Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('member.dashboard');
        Route::post('/invite', [InviteController::class, 'send'])->middleware('throttle:member-invite')->name('member.invite.send');

        Route::get('/wallet', [WalletController::class, 'index'])->name('member.wallet.index');
        Route::post('/wallet/withdraw', [WalletController::class, 'requestWithdrawal'])->name('member.wallet.request');
        Route::put('/wallet/bank-details', [WalletController::class, 'updateBankDetails'])->name('member.wallet.bank-details');

        Route::get('/downline', [DownlineController::class, 'index'])->name('member.downline.index');
        Route::get('/team', [DownlineController::class, 'team'])->name('member.team.index');
        Route::get('/pending', [DownlineController::class, 'pending'])->name('member.pending.index');
        Route::get('/levels', [DownlineController::class, 'levels'])->name('member.levels.index');
        Route::get('/reports', [MemberReportController::class, 'index'])->name('member.reports.index');
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->name('login.submit')->middleware('throttle:admin-login');
        // The code texted to the staff member's mobile, after the right email and password (when switched on).
        Route::get('/otp-challenge', [AdminOtpChallengeController::class, 'create'])->name('otp.challenge');
        Route::post('/otp-challenge', [AdminOtpChallengeController::class, 'store'])->middleware('throttle:admin-otp')->name('otp.verify');
        Route::post('/otp-challenge/resend', [AdminOtpChallengeController::class, 'resend'])->middleware('throttle:admin-otp')->name('otp.resend');

        // The second step of signing in, for staff who switched on two-factor sign-in.
        Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
        Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.verify');
    });

    Route::middleware(['auth:web', 'admin', AuditAdminActions::class])->group(function () {
        Route::get('cycles/simulate', [CycleSimulationController::class, 'show'])->name('cycles.simulate');
        Route::post('cycles/simulate', [CycleSimulationController::class, 'run'])->name('cycles.simulate.run');
        Route::get('refunds', [RefundController::class, 'index'])->name('refunds.index');
        Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        Route::get('audit-log/download', [AuditLogController::class, 'csv'])->name('audit-log.csv');
        Route::get('account/two-factor', [TwoFactorController::class, 'show'])->name('account.two-factor');
        Route::post('account/two-factor', [TwoFactorController::class, 'enable'])->name('account.two-factor.enable');
        Route::post('account/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('account.two-factor.confirm');
        Route::delete('account/two-factor', [TwoFactorController::class, 'disable'])->name('account.two-factor.disable');
        Route::put('team/{user}/two-factor-reset', [TeamController::class, 'resetTwoFactor'])->name('team.two-factor-reset');
        Route::get('orders/{order}/credit-note', [CreditNoteController::class, 'admin'])->name('orders.credit-note');
        Route::post('orders/{order}/credit-note', [CreditNoteController::class, 'store'])->name('orders.credit-note.store');
        Route::get('reports/gst', [ReportController::class, 'gst'])->name('reports.gst');
        Route::get('reports/gst/csv', [ReportController::class, 'gstCsv'])->name('reports.gst.csv');

        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Bulk upload from Excel (categories, products, plans). Declared before each resource so "import" is never
        // read as an id.
        Route::get('categories/import', [CategoryImportController::class, 'create'])->name('categories.import');
        Route::post('categories/import', [CategoryImportController::class, 'store'])->name('categories.import.store');
        Route::get('categories/import/template', [CategoryImportController::class, 'template'])->name('categories.import.template');
        Route::get('categories/import/sample', [CategoryImportController::class, 'sample'])->name('categories.import.sample');
        Route::resource('categories', AdminCategoryController::class)->except('show', 'destroy')
            ->parameters(['categories' => 'category']);
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('products/import', [ProductImportController::class, 'create'])->name('products.import');
        Route::post('products/import', [ProductImportController::class, 'store'])->name('products.import.store');
        Route::get('products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::get('products/import/sample', [ProductImportController::class, 'sample'])->name('products.import.sample');
        Route::resource('products', AdminProductController::class)->except('show')
            ->parameters(['products' => 'product']);

        Route::get('plans/import', [PlanImportController::class, 'create'])->name('plans.import');
        Route::post('plans/import', [PlanImportController::class, 'store'])->name('plans.import.store');
        Route::get('plans/import/template', [PlanImportController::class, 'template'])->name('plans.import.template');
        Route::get('plans/import/sample', [PlanImportController::class, 'sample'])->name('plans.import.sample');
        Route::put('plans/{plan}/toggle', [AdminPlanController::class, 'toggle'])->name('plans.toggle');
        Route::resource('plans', AdminPlanController::class)->except('show', 'destroy')
            ->parameters(['plans' => 'plan']);

        Route::get('messages', [AdminMessageController::class, 'index'])->name('messages.index');
        Route::put('messages/{message}/read', [AdminMessageController::class, 'markRead'])->name('messages.read');

        Route::get('activation', [ActivationController::class, 'index'])->name('activation.index');
        Route::get('members', [AdminMemberController::class, 'index'])->name('members.index');
        Route::get('members/{member}', [AdminMemberController::class, 'show'])->name('members.show');
        Route::get('members/{member}/network', [AdminMemberController::class, 'network'])->name('members.network');
        Route::get('members/{member}/levels', [AdminMemberController::class, 'levels'])->name('members.levels');

        Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}/invoice', [InvoiceController::class, 'admin'])->name('orders.invoice');
        Route::delete('orders/{order}', [AdminOrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::put('payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
        Route::put('payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');
        Route::put('payments/{payment}/paid-at', [AdminPaymentController::class, 'changePaidAt'])->name('payments.paid-at');

        Route::get('cycles', [CycleController::class, 'index'])->name('cycles.index');
        Route::post('cycles', [CycleController::class, 'store'])->name('cycles.store');
        Route::put('cycles/{cycle}/approve', [CycleController::class, 'approve'])->name('cycles.approve');

        Route::get('withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::put('withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::put('withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('withdrawals.reject');
        Route::put('withdrawals/{withdrawal}/mark-paid', [AdminWithdrawalController::class, 'markPaid'])->name('withdrawals.mark-paid');

        Route::get('dispatch', [DispatchController::class, 'index'])->name('dispatch.index');
        Route::post('dispatch', [DispatchController::class, 'store'])->name('dispatch.store');
        Route::get('dispatch/{batch}', [DispatchController::class, 'show'])->name('dispatch.show');
        Route::post('dispatch/{batch}/items', [DispatchController::class, 'addItem'])->name('dispatch.add-item');
        Route::delete('dispatch/{batch}/items/{withdrawal}', [DispatchController::class, 'removeItem'])->name('dispatch.remove-item');
        Route::put('dispatch/{batch}/release', [DispatchController::class, 'release'])->name('dispatch.release');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('settings/ranks', [SettingsController::class, 'updateRanks'])->name('settings.ranks');

        Route::get('account/password', [AccountController::class, 'edit'])->name('account.password');
        Route::put('account/password', [AccountController::class, 'update'])->name('account.password.update');
        Route::put('account/mobile', [AccountController::class, 'mobile'])->name('account.mobile');

        Route::get('guide', [GuideController::class, 'index'])->name('guide.index');

        Route::post('regions/{region}/root', [RegionController::class, 'root'])->name('regions.root');
        Route::resource('regions', RegionController::class)->except('show', 'destroy')
            ->parameters(['regions' => 'region']);

        Route::put('team/{user}/password', [TeamController::class, 'resetPassword'])->name('team.password');
        Route::resource('team', TeamController::class)->except('show')->parameters(['team' => 'user']);

        Route::get('site-content', [SiteContentController::class, 'edit'])->name('site-content.edit');
        Route::put('site-content', [SiteContentController::class, 'update'])->name('site-content.update');

        Route::resource('testimonials', AdminTestimonialController::class)->except('show')
            ->parameters(['testimonials' => 'testimonial']);

        Route::get('reports/overview', [ReportController::class, 'overview'])->name('reports.overview');
        Route::get('reports/overview/trend/csv', [ReportController::class, 'overviewTrendCsv'])->name('reports.overview.trend.csv');

        Route::get('reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('reports/sales/csv', [ReportController::class, 'salesCsv'])->name('reports.sales.csv');
        Route::get('reports/sales/top-buyers/csv', [ReportController::class, 'salesTopBuyersCsv'])->name('reports.sales.top-buyers.csv');
        Route::get('reports/sales/purchases/csv', [ReportController::class, 'salesPurchasesCsv'])->name('reports.sales.purchases.csv');

        Route::get('reports/payouts', [ReportController::class, 'payouts'])->name('reports.payouts');
        Route::get('reports/payouts/csv', [ReportController::class, 'payoutsCsv'])->name('reports.payouts.csv');
        Route::get('reports/payouts/by-type/csv', [ReportController::class, 'payoutsByTypeCsv'])->name('reports.payouts.by-type.csv');
        Route::get('reports/payouts/top-earners/csv', [ReportController::class, 'payoutsTopEarnersCsv'])->name('reports.payouts.top-earners.csv');

        Route::get('reports/levels', [ReportController::class, 'levels'])->name('reports.levels');
        Route::get('reports/levels/csv', [ReportController::class, 'levelsCsv'])->name('reports.levels.csv');
        Route::get('reports/levels/earners/csv', [ReportController::class, 'levelsEarnersCsv'])->name('reports.levels.earners.csv');

        Route::get('reports/distribution', [ReportController::class, 'distribution'])->name('reports.distribution');
        Route::get('reports/distribution/csv', [ReportController::class, 'distributionCsv'])->name('reports.distribution.csv');

        Route::get('reports/cascade', [ReportController::class, 'cascade'])->name('reports.cascade');
        Route::get('reports/cascade/csv', [ReportController::class, 'cascadeCsv'])->name('reports.cascade.csv');
        Route::get('reports/cascade/pdf', [ReportController::class, 'cascadePdf'])->name('reports.cascade.pdf');

        Route::get('reports/pending', [ReportController::class, 'pending'])->name('reports.pending');
        Route::get('reports/pending/csv', [ReportController::class, 'pendingCsv'])->name('reports.pending.csv');
        Route::get('reports/pending/withdrawals/csv', [ReportController::class, 'pendingWithdrawalsCsv'])->name('reports.pending.withdrawals.csv');
        Route::get('reports/pending/unsettled/csv', [ReportController::class, 'pendingUnsettledCsv'])->name('reports.pending.unsettled.csv');

        Route::get('reports/compliance', [ReportController::class, 'compliance'])->name('reports.compliance');
        Route::get('reports/compliance/csv', [ReportController::class, 'complianceCsv'])->name('reports.compliance.csv');
        Route::get('reports/compliance/overpaid/csv', [ReportController::class, 'complianceOverpaidCsv'])->name('reports.compliance.overpaid.csv');
        Route::get('reports/compliance/cost-cap/csv', [ReportController::class, 'complianceCostCapCsv'])->name('reports.compliance.cost-cap.csv');

        Route::get('reports/repurchase', [ReportController::class, 'repurchase'])->name('reports.repurchase');
        Route::get('reports/repurchase/csv', [ReportController::class, 'repurchaseCsv'])->name('reports.repurchase.csv');
        Route::get('reports/repurchase/orders/csv', [ReportController::class, 'repurchaseOrdersCsv'])->name('reports.repurchase.orders.csv');
        Route::get('reports/repurchase/buyers/csv', [ReportController::class, 'repurchaseBuyersCsv'])->name('reports.repurchase.buyers.csv');
    });
});
