<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use App\Mail\SubscriptionRenewalReminder;
use App\Services\NotificationService;

class SubscriptionService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Check if a company is eligible for trial
     */
    public function checkTrialEligibility(Company $company): bool
    {
        // Check if company already had a subscription
        $hasSubscription = Subscription::where('company_id', $company->id)
            ->whereIn('status', ['trial', 'active', 'expired', 'cancelled'])
            ->exists();

        return !$hasSubscription;
    }

    /**
     * Activate trial subscription for a new company
     */
    public function activateTrial(Company $company): Subscription
    {
        if (!$this->checkTrialEligibility($company)) {
            throw new \Exception('Company is not eligible for trial.');
        }

        $trialPlan = SubscriptionPlan::where('billing_cycle', 'trial')->firstOrFail();

        return Subscription::create([
            'company_id' => $company->id,
            'plan_id' => $trialPlan->id,
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'trial_orders_used' => 0,
            'auto_renew' => false,
        ]);
    }

    /**
     * Check if trial has expired (either 14 days OR 50 orders)
     */
    public function checkTrialExpiry(Subscription $subscription): bool
    {
        if (!$subscription->isTrial()) {
            return false;
        }

        // Check days
        if ($subscription->trial_ends_at && now()->greaterThan($subscription->trial_ends_at)) {
            return true;
        }

        // Check orders
        if ($subscription->trial_orders_used >= 50) {
            return true;
        }

        return false;
    }

    /**
     * Increment trial order count
     */
    public function incrementTrialOrders(Subscription $subscription): void
    {
        if ($subscription->isTrial()) {
            $subscription->increment('trial_orders_used');

            // Check if limit reached
            if ($this->checkTrialExpiry($subscription)) {
                $this->expireSubscription($subscription);
            }
        }
    }

    /**
     * Activate a paid subscription
     */
    public function activateSubscription(Company $company, SubscriptionPlan $plan, Carbon $startDate = null): Subscription
    {
        $startDate = $startDate ?? now();
        $endDate = $this->calculatePeriodEnd($startDate, $plan->billing_cycle);

        // Cancel any existing active subscription
        $existingSubscription = $company->subscription;
        if ($existingSubscription && $existingSubscription->isActive()) {
            $this->cancelSubscription($existingSubscription, false);
        }

        return Subscription::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => $startDate,
            'current_period_end' => $endDate,
            'auto_renew' => true,
        ]);
    }

    /**
     * Activate subscription status after payment
     */
    public function activateSubscriptionStatus(Subscription $subscription): void
    {
        $startDate = now();
        $endDate = $this->calculatePeriodEnd($startDate, $subscription->plan->billing_cycle);

        $subscription->update([
            'status' => 'active',
            'current_period_start' => $startDate,
            'current_period_end' => $endDate,
            'trial_ends_at' => null, // Clear trial if it was trial
            'grace_period_ends_at' => null,
            'auto_renew' => true,
        ]);
    }

    /**
     * Calculate period end date based on billing cycle
     */
    private function calculatePeriodEnd(Carbon $startDate, string $billingCycle): Carbon
    {
        return match ($billingCycle) {
            'monthly' => $startDate->copy()->addMonth(),
            'quarterly' => $startDate->copy()->addMonths(3),
            'yearly' => $startDate->copy()->addYear(),
            default => $startDate->copy()->addMonth(),
        };
    }

    /**
     * Renew subscription
     */
    public function renewSubscription(Subscription $subscription): Subscription
    {
        if (!$subscription->auto_renew) {
            throw new \Exception('Auto-renewal is disabled for this subscription.');
        }

        $newStart = $subscription->current_period_end;
        $newEnd = $this->calculatePeriodEnd($newStart, $subscription->plan->billing_cycle);

        $subscription->update([
            'status' => 'active',
            'current_period_start' => $newStart,
            'current_period_end' => $newEnd,
            'grace_period_ends_at' => null,
        ]);

        return $subscription;
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(Subscription $subscription, bool $immediate = false): void
    {
        if ($immediate) {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'auto_renew' => false,
            ]);
        } else {
            // Cancel at end of period
            $subscription->update([
                'auto_renew' => false,
                'cancelled_at' => now(),
            ]);
        }
    }

    /**
     * Expire subscription and start grace period
     */
    public function expireSubscription(Subscription $subscription): void
    {
        $subscription->update([
            'status' => 'grace_period',
            'grace_period_ends_at' => now()->addDays(7),
        ]);
    }

    /**
     * Check all subscriptions for expiry (run daily via cron)
     */
    public function checkExpiry(): void
    {
        // Check active subscriptions that have passed their end date
        Subscription::where('status', 'active')
            ->where('current_period_end', '<', now())
            ->each(function ($subscription) {
                $this->expireSubscription($subscription);
            });

        // Check trial subscriptions
        Subscription::where('status', 'trial')
            ->each(function ($subscription) {
                if ($this->checkTrialExpiry($subscription)) {
                    $this->expireSubscription($subscription);
                }
            });

        // Check grace period subscriptions
        Subscription::where('status', 'grace_period')
            ->where('grace_period_ends_at', '<', now())
            ->each(function ($subscription) {
                $subscription->update(['status' => 'expired']);
            });
    }

    /**
     * Send renewal reminders (run daily via cron)
     */
    public function sendRenewalReminders(): void
    {
        $reminders = [7, 3];

        foreach ($reminders as $days) {
            $date = now()->addDays($days)->startOfDay();
            
            Subscription::with(['company.owner', 'plan'])
                ->where('status', 'active')
                ->whereDate('current_period_end', $date)
                ->each(function ($subscription) use ($days) {
                    $company = $subscription->company;
                    $owner = $company->owner;
                    
                    if (!$owner) return;

                    $message = "Your subscription plan '{$subscription->plan->name}' expires in {$days} days. Please renew to avoid interruption.";
                    
                    // 1. Send In-App Notification
                    $this->notificationService->notifyUser(
                        $owner->id,
                        'Subscription Renewal Reminder',
                        $message,
                        null,
                        $company->id
                    );

                    // 2. Send Email
                    try {
                        Mail::to($owner->email)->send(new SubscriptionRenewalReminder(
                            $company->name,
                            $subscription->plan->name,
                            $subscription->current_period_end->format('d M Y')
                        ));
                    } catch (\Exception $e) {
                        \Log::error("Failed to send renewal email to {$owner->email}: " . $e->getMessage());
                    }
                });
        }
    }

    /**
     * Limit account to view-only mode
     */
    public function limitAccount(Company $company): void
    {
        // This will be checked by middleware
        // Companies with expired subscriptions will be restricted
    }

    /**
     * Create invoice for subscription
     */
    public function createInvoice(Subscription $subscription): Invoice
    {
        $plan = $subscription->plan;
        $invoiceNumber = 'INV-' . strtoupper(uniqid());

        $invoice = Invoice::create([
            'company_id' => $subscription->company_id,
            'subscription_id' => $subscription->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $plan->final_price,
            'tax' => $plan->final_price * 0.18, // 18% GST
            'total' => $plan->final_price * 1.18,
            'status' => 'pending',
            'due_date' => now()->addDays(7),
        ]);

        // Generate PDF
        $this->generateInvoicePdf($invoice);

        return $invoice;
    }

    /**
     * Generate PDF for an invoice
     */
    public function generateInvoicePdf(Invoice $invoice): string
    {
        $invoice->load(['company', 'subscription.plan']);
        
        $pdf = Pdf::loadView('subscription.invoice-pdf', compact('invoice'));
        
        $filename = 'invoices/' . $invoice->invoice_number . '.pdf';
        Storage::disk('public')->put($filename, $pdf->output());
        
        $invoice->update(['invoice_pdf_path' => $filename]);
        
        return $filename;
    }

    /**
     * Check if a company can add more users based on their plan
     */
    public function canAddUser(Company $company): bool
    {
        $subscription = $company->subscription;
        if (!$subscription) {
            return false;
        }

        $plan = $subscription->plan;
        $features = $plan->features;
        
        // Default limits if not specified in plan features
        $userLimit = $features['user_limit'] ?? ($plan->billing_cycle === 'trial' ? 2 : 10);

        $currentUserCount = $company->users()->count();

        return $currentUserCount < $userLimit;
    }
}
