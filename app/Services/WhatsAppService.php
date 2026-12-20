<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    protected string $accessToken;
    protected string $phoneNumberId;
    protected string $apiVersion = 'v22.0';
    protected string $baseUrl;

    public function __construct()
    {
        $this->accessToken = config('services.whatsapp.access_token');
        $this->phoneNumberId = config('services.whatsapp.phone_number_id');
        $this->baseUrl = "https://graph.facebook.com/{$this->apiVersion}";
    }

    protected function isConfigured(): bool
    {
        return !empty($this->accessToken) && !empty($this->phoneNumberId);
    }

    /**
     * Send a WhatsApp text message.
     */
    public function sendMessage(string $to, string $message): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Business is not configured. Set WHATSAPP_ACCESS_TOKEN and WHATSAPP_PHONE_NUMBER_ID.');
        }

        $to = preg_replace('/^\+/', '', $to);

        try {
            $response = Http::withToken($this->accessToken)
                ->post("{$this->baseUrl}/{$this->phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);

            if ($response->failed()) {
                Log::error('WhatsApp send message failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'to' => $to,
                ]);
                return [
                    'success' => false,
                    'error' => $response->json('error.message', 'Unknown error'),
                    'status' => $response->status(),
                ];
            }

            $data = $response->json();
            Log::info('WhatsApp message sent', [
                'message_id' => $data['messages'][0]['id'] ?? null,
                'to' => $to,
            ]);

            return [
                'success' => true,
                'message_id' => $data['messages'][0]['id'] ?? null,
                'contacts' => $data['contacts'] ?? [],
            ];
        } catch (Throwable $e) {
            Log::error('WhatsApp send message exception', [
                'error' => $e->getMessage(),
                'to' => $to,
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send a WhatsApp template message.
     */
    public function sendTemplate(string $to, string $templateName, string $languageCode = 'en', array $components = []): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Business is not configured.');
        }

        $to = preg_replace('/^\+/', '', $to);

        try {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => $languageCode],
                ],
            ];

            if (!empty($components)) {
                $payload['template']['components'] = $components;
            }

            $response = Http::withToken($this->accessToken)
                ->post("{$this->baseUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->failed()) {
                Log::error('WhatsApp send template failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'to' => $to,
                    'template' => $templateName,
                ]);
                return [
                    'success' => false,
                    'error' => $response->json('error.message', 'Unknown error'),
                    'status' => $response->status(),
                ];
            }

            $data = $response->json();
            return [
                'success' => true,
                'message_id' => $data['messages'][0]['id'] ?? null,
                'contacts' => $data['contacts'] ?? [],
            ];
        } catch (Throwable $e) {
            Log::error('WhatsApp send template exception', [
                'error' => $e->getMessage(),
                'to' => $to,
                'template' => $templateName,
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send Order Received Confirmation template.
     */
    public function sendOrderReceived(string $to, array $params): array
    {
        return $this->sendTemplate($to, 'order_received_confirmation', 'en', [
            ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $params)],
        ]);
    }

    /**
     * Send Order Processing/Completed template.
     */
    public function sendOrderProcessing(string $to, array $params): array
    {
        return $this->sendTemplate($to, 'order_processing_update', 'en', [
            ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $params)],
        ]);
    }

    /**
     * Send Order Delivered template.
     */
    public function sendOrderDelivered(string $to, array $params): array
    {
        return $this->sendTemplate($to, 'order_delivered_confirmation', 'en', [
            ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $params)],
        ]);
    }

    /**
     * Send Payment Received template.
     */
    public function sendPaymentReceived(string $to, array $params): array
    {
        return $this->sendTemplate($to, 'payment_received_confirmation', 'en', [
            ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $params)],
        ]);
    }

    /**
     * Send Payment Pending Reminder template.
     */
    public function sendPaymentReminder(string $to, array $params): array
    {
        return $this->sendTemplate($to, 'payment_pending_reminder', 'en', [
            ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $params)],
        ]);
    }

    /**
     * Send Order Cancelled template.
     */
    public function sendOrderCancelled(string $to, array $params): array
    {
        return $this->sendTemplate($to, 'order_cancelled_notification', 'en', [
            ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $params)],
        ]);
    }

    /**
     * Get phone number info.
     */
    public function getPhoneNumberInfo(?string $phoneNumberId = null): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Business is not configured.');
        }

        $id = $phoneNumberId ?? $this->phoneNumberId;

        try {
            $response = Http::withToken($this->accessToken)
                ->get("{$this->baseUrl}/{$id}");

            if ($response->failed()) {
                return ['success' => false, 'error' => $response->json('error.message', 'Unknown error')];
            }

            return ['success' => true, 'data' => $response->json()];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get message status by message ID.
     */
    public function getMessageStatus(string $messageId): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Business is not configured.');
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->get("{$this->baseUrl}/{$messageId}");

            if ($response->failed()) {
                return ['success' => false, 'error' => $response->json('error.message', 'Unknown error')];
            }

            return ['success' => true, 'data' => $response->json()];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
