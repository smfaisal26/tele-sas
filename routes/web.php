<?php

use App\Http\Controllers as C;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/dashboard'));
Route::get('/login', [C\AuthController::class, 'show'])->name('login');
Route::post('/login', [C\AuthController::class, 'login'])->middleware('throttle:30,1');
Route::get('/m/{code}', [C\SmmController::class, 'showMedia'])->where('code', '[A-Za-z0-9]{6,16}');
Route::get('/register', [C\RegisterController::class, 'show']);
Route::post('/register', [C\RegisterController::class, 'store'])->middleware('throttle:5,1');
// company admin renew page: reachable even after expiry (only needs login)
Route::middleware('auth')->group(function () {
    Route::get('/subscription', [C\SubscriptionController::class, 'show']);
    Route::get('/sms', [C\SmsController::class, 'index'])->middleware('role:admin');
    Route::post('/sms', [C\SmsController::class, 'save'])->middleware('role:admin');
    Route::post('/sms/recharge', [C\SmsController::class, 'recharge'])->middleware(['role:admin', 'throttle:5,1']);
    Route::post('/sms/test', [C\SmsController::class, 'test'])->middleware(['role:admin', 'throttle:5,1']);
    Route::post('/subscription/renew', [C\SubscriptionController::class, 'renew'])->middleware('throttle:5,1');
});
Route::post('/logout', [C\AuthController::class, 'logout'])->name('logout');
Route::post('/webhook/steadfast/{company}/{token}', [C\WebhookController::class, 'steadfast']);

// Super admin
Route::middleware('role:super_admin')->prefix('super')->group(function () {
    Route::get('/', [C\SuperController::class, 'index']);
    Route::get('/companies/create', [C\SuperController::class, 'create']);
    Route::post('/companies', [C\SuperController::class, 'store']);
    Route::get('/companies/{company}/edit', [C\SuperController::class, 'edit']);
    Route::put('/companies/{company}', [C\SuperController::class, 'update']);
    Route::post('/companies/{company}/toggle', [C\SuperController::class, 'toggle']);
    Route::post('/companies/{company}/login', [C\SuperController::class, 'loginAs']);
    Route::post('/companies/{company}/renew', [C\SuperController::class, 'renew']);
    Route::get('/plans', [C\SuperController::class, 'plans']);
    Route::post('/plans', [C\SuperController::class, 'savePlan']);
    Route::get('/plans/{plan}/edit', [C\SuperController::class, 'editPlan']);
    Route::put('/plans/{plan}', [C\SuperController::class, 'savePlan']);
    Route::get('/payments', [C\SuperController::class, 'payments']);
    Route::get('/registrations', [C\SuperController::class, 'registrations']);
    Route::get('/payment-methods', [C\SuperController::class, 'paymentMethods']);
    Route::get('/referrals', [C\SuperController::class, 'referrals']);
    Route::get('/sms', [C\SuperController::class, 'sms']);
    Route::post('/sms', [C\SuperController::class, 'saveSms']);
    Route::post('/sms/recharges/{rc}', [C\SuperController::class, 'smsRecharge']);
    Route::post('/sms/companies/{company}', [C\SuperController::class, 'smsCompany']);
    Route::post('/referrals/settings', [C\SuperController::class, 'saveReferralSettings']);
    Route::post('/referrals/pay', [C\SuperController::class, 'payReferral']);
    Route::post('/payment-methods', [C\SuperController::class, 'savePaymentMethods']);
    Route::post('/registrations/{reg}/approve', [C\SuperController::class, 'approveRegistration']);
    Route::post('/registrations/{reg}/reject', [C\SuperController::class, 'rejectRegistration']);
});

Route::middleware('role')->group(function () {
    Route::get('/smm/go/{lead}', [C\SmmController::class, 'go'])->whereNumber('lead');
    Route::get('/smm/history', [C\SmmController::class, 'history']);
    Route::get('/dashboard', [C\DashboardController::class, 'index']);
    Route::get('/wallet', [C\WalletController::class, 'mine']);
    Route::get('/profile', [C\ProfileController::class, 'edit']);
    Route::post('/profile', [C\ProfileController::class, 'update']);
    Route::post('/wallet/withdraw', [C\WalletController::class, 'requestWithdraw']);
});

// Agent
Route::middleware('role:agent')->prefix('dialer')->group(function () {
    Route::get('/', [C\DialerController::class, 'index']);
    Route::post('/auto', [C\DialerController::class, 'toggleAuto']);
    Route::post('/live', [C\DialerController::class, 'liveStatus']);
    Route::get('/orders', [C\DialerController::class, 'myOrders']);
    Route::get('/followups', [C\DialerController::class, 'followups']);
    Route::get('/dashboard', [C\DialerController::class, 'dashboard']);
    Route::get('/lists', [C\DialerController::class, 'lists']);
    Route::get('/smm', [C\SmmController::class, 'mine']);
    Route::get('/lists/{group}/call', [C\DialerController::class, 'useList'])->whereNumber('group');
    Route::post('/call-via', [C\DialerController::class, 'callVia']);
    Route::get('/manual-order', [C\DialerController::class, 'manualOrderForm']);
    Route::post('/manual-order', [C\DialerController::class, 'manualOrderStore']);
    Route::get('/{lead}/courier-check', [C\DialerController::class, 'courierCheck']);
    Route::get('/{lead}/call', [C\DialerController::class, 'call']);
    Route::get('/{lead}/open', [C\DialerController::class, 'callNow']);
    Route::get('/{lead}/whatsapp', [C\DialerController::class, 'whatsapp']);
    Route::post('/{lead}/status', [C\DialerController::class, 'status']);
    Route::post('/{lead}/skip', [C\DialerController::class, 'skip']);
    Route::get('/{lead}/order', [C\DialerController::class, 'orderForm']);
    Route::post('/{lead}/order', [C\DialerController::class, 'orderStore']);
});

// Team leader + managers + admin
Route::middleware('role:admin,manager,team_leader')->group(function () {
    Route::middleware('tlperm:monitor')->group(function () {
        Route::get('/team/live', [C\TeamController::class, 'live']);
        Route::get('/team/calls', [C\TeamController::class, 'calls']);
        Route::get('/team/calls/{call}/recording', [C\TeamController::class, 'recording']);
        Route::post('/team/calls/{call}/feedback', [C\TeamController::class, 'feedback']);
    });
    Route::middleware('tlperm:reports')->group(function () {
        Route::get('/team/report', fn () => redirect('/reports?tab=agents'));
        Route::get('/reports', [C\ReportController::class, 'index']);
    });
    Route::middleware('tlperm:assign,leads')->group(function () {
        Route::get('/smm', [C\SmmController::class, 'index']);
        Route::post('/smm/assign', [C\SmmController::class, 'assign']);
        Route::post('/smm/unassign', [C\SmmController::class, 'unassign']);
        Route::post('/smm/templates', [C\SmmController::class, 'templatesSave']);
        Route::get('/groups', [C\GroupController::class, 'index']);
        Route::get('/groups/{group}', [C\GroupController::class, 'open'])->whereNumber('group');
        Route::post('/groups/{group}/distribute', [C\GroupController::class, 'distribute'])->whereNumber('group');
        Route::get('/leads', [C\LeadController::class, 'index']);
        Route::get('/leads/{lead}', [C\LeadController::class, 'show'])->whereNumber('lead');
        Route::post('/leads/assign', [C\LeadController::class, 'assign']);
        Route::post('/leads/reassign', [C\LeadController::class, 'reassign']);
        Route::post('/leads/unassign', [C\LeadController::class, 'unassign']);
    });
    // users: admin / manager(users perm) / team leader (own agents) - checked in controller
    Route::resource('users', C\UserController::class)->except('show', 'destroy');
    Route::post('/users/{user}/toggle', [C\UserController::class, 'toggle']);
});

// Admin + manager + team leader (permission based: only what is ticked)
Route::middleware('role:admin,manager,team_leader')->group(function () {
    Route::middleware('perm:products')->group(function () {
        Route::resource('products', C\ProductController::class)->except('show');
        Route::post('/products/{product}/stock', [C\ProductController::class, 'stock']);
    });
    Route::middleware('perm:leads')->group(function () {
        Route::get('/leads/upload', [C\LeadController::class, 'uploadForm']);
        Route::get('/leads/products', [C\LeadController::class, 'numberProducts']);
        Route::post('/leads/upload', [C\LeadController::class, 'upload']);
        Route::delete('/lead-groups/{group}', [C\LeadController::class, 'destroyGroup']);
        Route::post('/lead-groups/{group}/copy', [C\LeadController::class, 'copyGroup']);
        Route::post('/leads/copy-selected', [C\LeadController::class, 'copySelected']);
        Route::get('/lead-groups/{group}/download', [C\LeadController::class, 'downloadGroup']);
        Route::get('/blacklist', [C\LeadController::class, 'blacklist']);
        Route::post('/blacklist', [C\LeadController::class, 'addBlacklist']);
        Route::delete('/blacklist/{row}', [C\LeadController::class, 'removeBlacklist']);
    });
    Route::middleware('perm:orders')->group(function () {
        Route::get('/orders', [C\OrderController::class, 'index']);
        Route::get('/orders/create', [C\OrderController::class, 'create']);
        Route::post('/orders', [C\OrderController::class, 'store']);
        Route::post('/orders/bulk', [C\OrderController::class, 'bulk']);
        Route::get('/orders/{order}', [C\OrderController::class, 'show']);
        Route::put('/orders/{order}', [C\OrderController::class, 'update']);
        Route::post('/orders/{order}/status', [C\OrderController::class, 'status']);
        Route::post('/orders/{order}/courier', [C\OrderController::class, 'courier']);
        Route::post('/orders/{order}/sync', [C\OrderController::class, 'sync']);
        Route::get('/orders/{order}/invoice', [C\OrderController::class, 'invoice']);
    });
    Route::middleware('perm:users')->group(function () {
        Route::get('/login-history', [C\UserController::class, 'logins']);
        Route::get('/wallets', [C\WalletController::class, 'admin']);
        Route::post('/wallets/bonus', [C\WalletController::class, 'bonus']);
        Route::post('/wallets/methods', [C\WalletController::class, 'methods']);
        Route::post('/withdraws/{req}', [C\WalletController::class, 'decide']);
    });
    Route::middleware('perm:settings')->group(function () {
        Route::get('/settings', [C\SettingsController::class, 'edit']);
        Route::post('/settings', [C\SettingsController::class, 'update']);
        Route::post('/settings/test-courier', [C\SettingsController::class, 'testCourier']);
    });
});
