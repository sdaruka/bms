<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected $subscriptionService;
    protected $paymentGatewayService;

    public function __construct(SubscriptionService $subscriptionService, \App\Services\PaymentGatewayService $paymentGatewayService)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && !in_array($user->role, ['admin', 'staff'], true)) {
                abort(403, 'Only admin or staff can initiate payments.');
            }
            return $next($request);
        })->only(['initiate']);
        $this->subscriptionService = $subscriptionService;
        $this->paymentGatewayService = $paymentGatewayService;
    }

    /**
     * Initiate payment for subscription
     */
    public function initiate(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        $company = auth()->user()->company;
        $plan = SubscriptionPlan::findOrFail($request->plan_id);

        // Create subscription
        $subscription = $this->subscriptionService->activateSubscription($company, $plan);

        // Create invoice
        $invoice = $this->subscriptionService->createInvoice($subscription);

        try {
            $paymentData = $this->paymentGatewayService->initiatePayment($invoice);
            
            // Return checkout view with payment data
            return view('subscription.checkout', compact('invoice', 'paymentData'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Payment initiation failed: ' . $e->getMessage());
        }
    }

    /**
     * Payment success callback
     */
    public function success(Invoice $invoice)
    {
        if ($invoice->company_id !== auth()->user()->company_id && !auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized access to this invoice.');
        }
        return view('subscription.payment-success', compact('invoice'));
    }

    /**
     * Payment callback from gateway
     */
    public function callback(Request $request)
    {
        try {
            // Verify payment signature
            $this->paymentGatewayService->verifyPayment($request->all());

            // Find transaction by Gateway Order ID
            $transaction = \App\Models\PaymentTransaction::where('gateway_order_id', $request->razorpay_order_id)->firstOrFail();

            // Update Transaction
            $transaction->update([
                'status' => 'success',
                'transaction_id' => $request->razorpay_payment_id,
                'gateway_response' => array_merge($transaction->gateway_response ?? [], $request->all()),
            ]);

            // Update Invoice
            $invoice = $transaction->invoice;
            if ($invoice->company_id !== auth()->user()->company_id && !auth()->user()->is_super_admin) {
                abort(403, 'Unauthorized access to this invoice.');
            }
            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // Activate Subscription
            $this->subscriptionService->activateSubscriptionStatus($invoice->subscription);
            
            return redirect()->route('subscription.dashboard')
                ->with('success', 'Payment processed successfully! Your subscription is now active.');

        } catch (\Exception $e) {
            return redirect()->route('subscription.dashboard')
                ->with('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Webhook handler for payment gateway
     */
    public function webhook(Request $request)
    {
        $signature = $request->header('X-Razorpay-Signature');
        $body = $request->getContent();

        try {
            // 1. Verify Signature
            $this->paymentGatewayService->verifyWebhookSignature($body, $signature);

            // 2. Process Event
            $data = json_decode($body, true);
            $event = $data['event'] ?? null;

            if ($event === 'payment.captured' || $event === 'order.paid') {
                $payment = $data['payload']['payment']['entity'];
                $notes = $payment['notes'] ?? [];
                $invoiceNumber = $notes['invoice_id'] ?? null;

                if ($invoiceNumber) {
                    $invoice = Invoice::where('invoice_number', $invoiceNumber)->first();

                    if ($invoice && $invoice->status !== 'paid') {
                        // Update Invoice
                        $invoice->update([
                            'status' => 'paid',
                            'paid_at' => now(),
                        ]);

                        // Update Transaction
                        $transaction = \App\Models\PaymentTransaction::where('invoice_id', $invoice->id)->first();
                        if ($transaction) {
                            $transaction->update([
                                'status' => 'success',
                                'transaction_id' => $payment['id'],
                                'gateway_response' => array_merge($transaction->gateway_response ?? [], $data),
                            ]);
                        }

                        // Activate Subscription
                        $this->subscriptionService->activateSubscriptionStatus($invoice->subscription);
                        
                        \Log::info("Webhook: Payment processed for Invoice #{$invoiceNumber}");
                    }
                }
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            \Log::error("Webhook Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Download invoice PDF
     */
    public function downloadInvoice(Invoice $invoice)
    {
        $user = auth()->user();
        
        // Authorization: Only company owner or super admin
        if (!$user->is_super_admin && $user->company_id !== $invoice->company_id) {
            abort(403, 'Unauthorized action.');
        }

        if (!$invoice->invoice_pdf_path || !\Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->invoice_pdf_path)) {
            // Regenerate if missing
            $this->subscriptionService->generateInvoicePdf($invoice);
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download($invoice->invoice_pdf_path);
    }
}
