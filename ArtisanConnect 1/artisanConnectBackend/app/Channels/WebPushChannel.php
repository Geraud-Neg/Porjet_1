<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use App\Helpers\WebPushHelper;

class WebPushChannel
{
    /**
     * Envoyer la notification donnée.
     */
    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toWebPush')) {
            return;
        }

        $data = $notification->toWebPush($notifiable);
        
        WebPushHelper::send(
            $notifiable->id,
            $data['title'],
            $data['body'],
            $data['url'] ?? '/'
        );
    }
}
