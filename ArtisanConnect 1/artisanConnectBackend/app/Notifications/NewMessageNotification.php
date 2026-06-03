<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Channels\WebPushChannel;

class NewMessageNotification extends Notification implements ShouldQueue, ShouldBroadcast
{
    use Queueable;

    public $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    public function via($notifiable): array
    {
        return ['database', 'broadcast', WebPushChannel::class];
    }

    public function toArray($notifiable): array
    {
        return [
            'message_id'     => $this->message->id,
            'reservation_id' => $this->message->reservation_id,
            'expediteur_id'  => $this->message->expediteur_id,
            'contenu'        => $this->message->contenu,
            'created_at'     => $this->message->created_at,
        ];
    }

    public function toWebPush($notifiable): array
    {
        $expediteurName = $this->message->expediteur->name ?? 'Un utilisateur';
        $contenu = $this->message->contenu;
        
        // Si c'est du JSON (fichier), on extrait le texte
        if (strpos($contenu, '{') === 0) {
            $data = json_decode($contenu, true);
            $contenu = $data['text'] ?? 'A envoyé un fichier';
        }

        return [
            'title' => 'Nouveau message de ' . $expediteurName,
            'body'  => $contenu,
            'url'   => '/dashboard-client.html' // À dynamiser si besoin
        ];
    }

    public function toBroadcast($notifiable): array
    {
        return $this->toArray($notifiable);
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.' . $this->message->destinataire_id)];
    }

    public function broadcastAs(): string
    {
        return 'notification';
    }
}