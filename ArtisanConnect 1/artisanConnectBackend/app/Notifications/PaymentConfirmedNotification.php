<?php

namespace App\Notifications;

use App\Models\Contrat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Channels\WebPushChannel;

class PaymentConfirmedNotification extends Notification implements ShouldQueue, ShouldBroadcast
{
    use Queueable;

    public $contrat;
    public $message;
    public $targetId;

    public function __construct($contrat, $message, $targetId)
    {
        $this->contrat = $contrat;
        $this->message = $message;
        $this->targetId = $targetId;
    }

    public function via($notifiable): array
    {
        return ['database', 'broadcast', WebPushChannel::class];
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'payment_confirmed',
            'contrat_id'     => $this->contrat->id,
            'reservation_id' => $this->contrat->reservation_id,
            'message'        => $this->message,
            'created_at'     => now(),
        ];
    }

    public function toWebPush($notifiable): array
    {
        return [
            'title' => 'Paiement Sécurisé !',
            'body'  => $this->message,
            'url'   => '/dashboard-client.html' 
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
