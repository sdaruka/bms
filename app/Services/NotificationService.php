<?php

namespace App\Services;

use App\Models\Notification;
use App\Events\NewNotification;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    /**
     * Send a notification to a specific user.
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param int|null $orderId
     * @return Notification|null
     */
    public function notifyUser(int $userId, string $title, string $message, ?int $orderId = null, ?int $companyId = null): ?Notification
    {
        try {
            // 1. Save in DB
            $notification = Notification::create([
                'company_id' => $companyId ?? auth()->user()->company_id ?? 1, // Fallback to 1 if absolutely necessary
                'user_id'  => $userId,
                'order_id' => $orderId,
                'title'    => $title,
                'message'  => $message,
                'is_read'  => false,
            ]);

            // 2. Broadcast via Laravel Echo/Pusher
            event(new NewNotification($notification));

            // 3. Send push via FCM
            $user = \App\Models\User::find($userId);
            
            if ($user && $user->fcm_token) {
                // Prepare notification data
                $notificationData = [
                    'title' => $title,
                    'body'  => $message,
                ];

                $dataPayload = [
                    'title'        => $title,
                    'body'         => $message,
                    'order_id'     => (string) $orderId,
                    'click_action' => $orderId ? route('orders.show', ['order' => $orderId]) : route('dashboard.index'),
                ];

                try {
                    $messaging = app(Messaging::class);

                    // Send to device token directly (more reliable for immediate delivery)
                    $cloudMessage = CloudMessage::withTarget('token', $user->fcm_token)
                        ->withNotification($notificationData)
                        ->withData($dataPayload);

                    $messaging->send($cloudMessage);
                    Log::info("FCM notification sent to user device", [
                        'user_id' => $userId,
                        'token' => substr($user->fcm_token, 0, 20) . '...'
                    ]);
                } catch (\Throwable $e) {
                    Log::warning("Failed to send FCM to device token, trying topic", [
                        'user_id' => $userId,
                        'error' => $e->getMessage()
                    ]);

                    // Fallback: Try sending to topic
                    try {
                        $messaging = app(Messaging::class);
                        $topic = 'user_' . $userId;
                        $cloudMessage = CloudMessage::withTarget('topic', $topic)
                            ->withNotification($notificationData)
                            ->withData($dataPayload);

                        $messaging->send($cloudMessage);
                        Log::info("FCM notification sent to topic", ['topic' => $topic]);
                    } catch (\Throwable $topicError) {
                        Log::error("Failed to send FCM notification via both methods", [
                            'user_id' => $userId,
                            'token_error' => $e->getMessage(),
                            'topic_error' => $topicError->getMessage()
                        ]);
                    }
                }
            } else {
                Log::info("No FCM token found for user", ['user_id' => $userId]);
            }

            return $notification;

        } catch (Throwable $e) {
            Log::error("NotificationService::notifyUser failed", [
                'userId'  => $userId,
                'title'   => $title,
                'message' => $message,
                'orderId' => $orderId,
                'error'   => $e->getMessage(),
            ]);
            return null;
        }
    }
}
