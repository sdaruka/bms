<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentGatewaySetting;
use Illuminate\Support\Facades\Http;
use Razorpay\Api\Api;

class PaymentGatewayService
{
    public function initiatePayment(Invoice $invoice)
    {
        // 1. Get Default Gateway
        $gateway = PaymentGatewaySetting::whereNull('company_id')
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if (!$gateway) {
            // Fallback: Get any active gateway
            $gateway = PaymentGatewaySetting::whereNull('company_id')
                ->where('is_active', true)
                ->first();
        }

        if (!$gateway) {
            throw new \Exception('No active payment gateway found.');
        }

        // 2. Route to specific gateway handler
        switch ($gateway->gateway_name) {
            case 'razorpay':
                return $this->initiateRazorpay($invoice, $gateway);
            case 'phonepe':
                return $this->initiatePhonePe($invoice, $gateway);
            case 'paytm':
                return $this->initiatePaytm($invoice, $gateway);
            default:
                throw new \Exception("Unsupported gateway: {$gateway->gateway_name}");
        }
    }

    protected function initiateRazorpay(Invoice $invoice, $gateway)
    {
        $keyId = $gateway->credentials['key_id'];
        $keySecret = $gateway->credentials['key_secret'];

        $api = new Api($keyId, $keySecret);

        $orderData = [
            'receipt'         => (string) $invoice->id,
            'amount'          => $invoice->total * 100, // Amount in paise
            'currency'        => 'INR',
            'notes'           => [
                'invoice_id' => $invoice->invoice_number,
                'company_id' => $invoice->company_id,
            ]
        ];

        $razorpayOrder = $api->order->create($orderData);

        // Create Pending Transaction
        \App\Models\PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'company_id' => $invoice->company_id,
            'gateway' => 'razorpay',
            'gateway_order_id' => $razorpayOrder['id'],
            'amount' => $invoice->total,
            'currency' => 'INR',
            'status' => 'pending',
            'gateway_response' => $razorpayOrder->toArray(),
        ]);

        return [
            'gateway' => 'razorpay',
            'order_id' => $razorpayOrder['id'],
            'key_id' => $keyId,
            'amount' => $invoice->total * 100,
            'currency' => 'INR',
            'name' => config('app.name'),
            'description' => "Invoice #{$invoice->invoice_number}",
            'prefill' => [
                'name' => $invoice->company->owner->name ?? '',
                'email' => $invoice->company->owner->email ?? '',
                'contact' => $invoice->company->phone ?? '',
            ],
            'theme' => [
                'color' => '#c19d53'
            ]
        ];
    }

    protected function initiatePhonePe(Invoice $invoice, $gateway)
    {
        // TODO: Implement PhonePe
        throw new \Exception('PhonePe integration pending.');
    }

    protected function initiatePaytm(Invoice $invoice, $gateway)
    {
        // TODO: Implement Paytm
        throw new \Exception('Paytm integration pending.');
    }
    public function verifyPayment(array $data)
    {
        // 1. Get Default Gateway
        $gateway = PaymentGatewaySetting::whereNull('company_id')
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if (!$gateway) {
             // Fallback
             $gateway = PaymentGatewaySetting::whereNull('company_id')
                ->where('is_active', true)
                ->first();
        }

        if (!$gateway) {
            throw new \Exception('No active payment gateway found for verification.');
        }

        switch ($gateway->gateway_name) {
            case 'razorpay':
                return $this->verifyRazorpay($data, $gateway);
            default:
                return true; // Skip verification for others for now
        }
    }

    protected function verifyRazorpay($data, $gateway)
    {
        if (empty($data['razorpay_payment_id']) || empty($data['razorpay_order_id']) || empty($data['razorpay_signature'])) {
            throw new \Exception('Invalid payment data.');
        }

        $api = new Api($gateway->credentials['key_id'], $gateway->credentials['key_secret']);

        try {
            $attributes = [
                'razorpay_order_id' => $data['razorpay_order_id'],
                'razorpay_payment_id' => $data['razorpay_payment_id'],
                'razorpay_signature' => $data['razorpay_signature']
            ];

            $api->utility->verifyPaymentSignature($attributes);
            return true;
        } catch (\Exception $e) {
            throw new \Exception('Signature verification failed: ' . $e->getMessage());
        }
    }

    public function verifyWebhookSignature($body, $signature)
    {
        // 1. Get Default Gateway
        $gateway = PaymentGatewaySetting::whereNull('company_id')
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if (!$gateway) {
             // Fallback
             $gateway = PaymentGatewaySetting::whereNull('company_id')
                ->where('is_active', true)
                ->first();
        }

        if (!$gateway) {
            throw new \Exception('No active payment gateway found for verification.');
        }

        switch ($gateway->gateway_name) {
            case 'razorpay':
                return $this->verifyRazorpayWebhook($body, $signature, $gateway);
            default:
                throw new \Exception("Webhook not supported for {$gateway->gateway_name}");
        }
    }

    protected function verifyRazorpayWebhook($body, $signature, $gateway)
    {
        $webhookSecret = $gateway->credentials['webhook_secret'] ?? null;
        
        if (!$webhookSecret) {
            throw new \Exception('Webhook secret not configured.');
        }

        $api = new Api($gateway->credentials['key_id'], $gateway->credentials['key_secret']);

        try {
            $api->utility->verifyWebhookSignature($body, $signature, $webhookSecret);
            return true;
        } catch (\Exception $e) {
            throw new \Exception('Webhook signature verification failed: ' . $e->getMessage());
        }
    }
}
