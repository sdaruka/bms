<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;

class NewNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;

    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    /**
     * The channel the event should broadcast on.
     */
    public function broadcastOn(): PrivateChannel
    {
        // ✅ Make sure your frontend Echo/Pusher is subscribed to this channel
        return new PrivateChannel('App.Models.User.' . $this->notification->user_id);
    }

    /**
     * Custom event name (instead of default "App\\Events\\NewNotification")
     */
    public function broadcastAs(): string
    {
        return 'NewNotification';
    }

    /**
     * The payload that gets broadcasted.
     */
    public function broadcastWith(): array
    {
        return [
            'id'        => $this->notification->id,
            'title'     => $this->notification->title,
            'message'   => $this->notification->message,
            'order_id'  => $this->notification->order_id,
            'is_read'   => $this->notification->is_read, // 🔥 helpful on frontend
            'created_at'=> $this->notification->created_at?->toDateTimeString(),
        ];
    }
}
