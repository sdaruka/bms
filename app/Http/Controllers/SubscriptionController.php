<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    protected $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && !in_array($user->role, ['admin', 'staff', 'tailor', 'artisan'], true)) {
                abort(403, 'Unauthorized access to subscription.');
            }
            return $next($request);
        })->except(['toggleAutoRenew', 'cancel']);
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && $user->role !== 'admin') {
                abort(403, 'Only company admin can manage subscription.');
            }
            return $next($request);
        })->only(['toggleAutoRenew', 'cancel']);
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Show subscription dashboard
     */
    public function dashboard()
    {
        $company = auth()->user()->company;
        $subscription = $company->subscription;
        $invoices = $subscription ? $subscription->invoices()->latest()->take(10)->get() : collect();

        return view('subscription.dashboard', compact('subscription', 'invoices'));
    }

    /**
     * Show upgrade page with pricing plans
     */
    public function upgrade()
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->where('billing_cycle', '!=', 'trial')
            ->get();

        $currentSubscription = auth()->user()->company->subscription;

        return view('subscription.upgrade', compact('plans', 'currentSubscription'));
    }

    /**
     * Toggle auto-renewal
     */
    public function toggleAutoRenew(Request $request)
    {
        $subscription = auth()->user()->company->subscription;

        if (!$subscription) {
            return back()->with('error', 'No active subscription found.');
        }

        $subscription->update(['auto_renew' => !$subscription->auto_renew]);

        return back()->with('success', 'Auto-renewal ' . ($subscription->auto_renew ? 'enabled' : 'disabled'));
    }

    /**
     * Cancel subscription
     */
    public function cancel(Request $request)
    {
        $subscription = auth()->user()->company->subscription;

        if (!$subscription) {
            return back()->with('error', 'No active subscription found.');
        }

        $this->subscriptionService->cancelSubscription($subscription, $request->boolean('immediate'));

        return back()->with('success', 'Subscription cancelled successfully.');
    }
}
