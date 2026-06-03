<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Channels\WebPushChannel;

class GeneralNotification extends Notification implements ShouldQueue, ShouldBroadcast
{
    use Queueable;

    public $title;
    public $message;
    public $targetId;
    public $url;
    public $reservationId;

    public function __construct($title, $message, $targetId, $url = '/dashboard-client.html', $reservationId = null)
    {
        $this->title = $title;
        $this->message = $message;
        $this->targetId = $targetId;
        $this->url = $url;
        $this->reservationId = $reservationId;
    }

    public function via($notifiable): array
    {
        return ['database', 'broadcast', WebPushChannel::class];
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'general',
            'title'          => $this->title,
            'message'        => $this->message,
            'reservation_id' => $this->reservationId,
            'url'            => $this->url,
            'created_at'     => now(),
        ];
    }

    public function toWebPush($notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->message,
            'url'   => $this->url
        ];
    }

    public function toBroadcast($notifiable): array
    {
        return $this->toArray($notifiable);
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.' . $this->targetId)];
    }

    public function broadcastAs(): string
    {
        return 'notification';
    }
}
