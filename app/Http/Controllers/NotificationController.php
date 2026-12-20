<?php

// app/Http/Controllers/NotificationController.php
namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Kreait\Firebase\Contract\Messaging;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
     public function index()
    {
        // 🟢 FIXED: Filter notifications by the authenticated user's ID
        $notifications = Auth::user()->notifications()->latest()->where('is_read', false)->paginate(4);
        return view('notifications.index', compact('notifications'));
    }

 public function getNotificationsApi()
    {
        // Get the top 5 latest unread notifications for the current user
        $notifications = Auth::user()->notifications()->latest()->where('is_read', false)->take(5)->get();

        // Format the notifications to include the order link
        $formattedNotifications = $notifications->map(function ($notification) {
            return [
                'id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'link' => $notification->order_id ? route('orders.show', $notification->order_id) : null
            ];
        });

        return response()->json($formattedNotifications);
    }
    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        if ($notification->user_id !== auth()->id()) {
            abort(403, 'You can only mark your own notifications as read.');
        }
        $notification->update(['is_read' => true]);

        return redirect()->back()->with('success', 'Notification marked as read.');
    }

   public function markAllAsRead()
{
    $user = Auth::user();
    $unreadCount = $user->notifications()->where('is_read', false)->count();

    if ($unreadCount > 0) {
        $user->notifications()->where('is_read', false)->update(['is_read' => true]);
    }

    return response()->json([
        'success' => true,
        'message' => $unreadCount > 0 
            ? 'All notifications marked as read.' 
            : 'No unread notifications.'
    ]);
}
    public function updateToken(Request $request, Messaging $messaging)
    {
        // 🟢 Validate the incoming request
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $user = Auth::user();

        if ($user) {
            // 🟢 Update the user's fcm_token in the database
            $user->update(['fcm_token' => $request->fcm_token]);

            // 🟢 Subscribe user to their topic for redundant delivery
            try {
                $topic = 'user_' . $user->id;
                $messaging->subscribeToTopic($topic, $request->fcm_token);
                // Log::info("User subscribed to topic", [
                //     'user_id' => $user->id,
                //     'topic' => $topic
                // ]);
            } catch (\Throwable $e) {
                Log::error("Failed to subscribe user to topic", [
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
            }

            return response()->json(['message' => 'FCM token updated successfully.'], 200);
        }

        return response()->json(['message' => 'User not authenticated.'], 401);
    }
}

