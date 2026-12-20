<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // Super admins bypass subscription checks
        if ($user && $user->is_super_admin) {
            return $next($request);
        }

        // Check if user has a company
        if (!$user || !$user->company_id) {
            return redirect()->route('dashboard')->with('error', 'No company assigned.');
        }

        $company = $user->company;
        $subscription = $company->subscription;

        // No subscription found
        if (!$subscription) {
            \Log::info("CheckSubscription: No subscription found for company {$company->id}");
            return redirect()->route('subscription.upgrade')->with('warning', 'Please activate a subscription to continue.');
        }

        \Log::info("CheckSubscription: Subscription found for company {$company->id}. Status: {$subscription->status}");

        // Check subscription status
        if ($subscription->isExpired()) {
            \Log::info("CheckSubscription: Subscription expired for company {$company->id}");
            return redirect()->route('subscription.upgrade')->with('error', 'Your subscription has expired. Please renew to continue.');
        }

        // Grace period warning
        if ($subscription->isInGracePeriod()) {
            $daysLeft = now()->diffInDays($subscription->grace_period_ends_at);
            session()->flash('warning', "Your subscription is in grace period. {$daysLeft} days remaining to renew.");
        }

        // Trial warning
        if ($subscription->isTrial()) {
            $daysLeft = $subscription->trialDaysRemaining();
            $ordersLeft = $subscription->trialOrdersRemaining();
            session()->flash('info', "Trial: {$daysLeft} days or {$ordersLeft} orders remaining.");
        }

        return $next($request);
    }
}
