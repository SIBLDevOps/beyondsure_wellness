<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\LedgerEntry;
use App\Models\Member;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Withdrawal;
use App\Services\RazorpayService;
use App\Support\CompensationSettings;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'memberCount' => Member::count(),
            'activeMemberCount' => Member::where('status', 'active')->count(),
            'pendingPayments' => Payment::where('status', 'pending')->count(),
            'unsettledOrders' => Order::where('status', 'paid')->whereNull('cycle_id')->count(),
            'withdrawalsToProcess' => Withdrawal::where('status', 'approved')
                ->whereDoesntHave('batches', fn ($q) => $q->where('status', 'draft'))
                ->count(),
            'pendingWithdrawals' => Withdrawal::where('status', 'pending')->count(),
            'unreadMessages' => ContactMessage::whereNull('read_at')->count(),
            // People who joined but never completed a purchase: the ones who most need a nudge.
            'noPurchaseMembers' => Member::whereDoesntHave('orders', fn ($q) => $q->whereIn('status', ['paid', 'settled']))->count(),
            // The "Set up your business" guide for a new install.
            'setup' => [
                'products' => Product::count(),
                'plans' => Plan::count(),
                'members' => Member::count(),
                'productsWithoutGst' => Product::whereNull('gst_pct')->count(),
                // Income is not posted, and a cycle cannot run, until every compensation setting has been saved.
                'compensationReady' => CompensationSettings::problems() === [],
                // Members can only pay once they are told where to send money (or online checkout is switched on).
                'paymentReady' => app(RazorpayService::class)->isConfigured()
                    || collect(array_keys(SiteContentController::paymentFields()))
                        ->reject(fn (string $key) => $key === 'pay_note')
                        ->contains(fn (string $key) => filled(Setting::get($key))),
            ],

            'recentOrders' => Order::with('member', 'plan')->latest()->limit(6)->get(),
            'recentPayments' => Payment::where('status', 'pending')->with('order.member')->latest()->limit(6)->get(),
            'recentWithdrawals' => Withdrawal::where('status', '!=', 'rejected')->with('member')->latest()->limit(6)->get(),
            'todayIncome' => (float) LedgerEntry::where('amount', '>', 0)->whereDate('created_at', today())->sum('amount'),
            'monthIncome' => (float) LedgerEntry::where('amount', '>', 0)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('amount'),
        ]);
    }
}
