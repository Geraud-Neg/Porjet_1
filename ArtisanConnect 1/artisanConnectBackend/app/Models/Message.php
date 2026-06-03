<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'reservation_id', 'expediteur_id', 'destinataire_id',
        'contenu', 'identite_masquee', 'lu',
    ];

    protected $casts = ['identite_masquee' => 'boolean', 'lu' => 'boolean'];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function expediteur() { return $this->belongsTo(User::class, 'expediteur_id'); }
    public function destinataire() { return $this->belongsTo(User::class, 'destinataire_id'); }

    /**
     * Génère un message système automatique dans le fil de discussion.
     */
    public static function sendSystemMessage($reservation, $text)
    {
        $message = self::create([
            'reservation_id' => $reservation->id,
            // On utilise l'ID de l'artisan comme fake sender, car le frontend ignorera l'expéditeur grâce au [SYSTEM]
            'expediteur_id' => $reservation->artisan_id, 
            'destinataire_id' => $reservation->client_id,
            'contenu' => '[SYSTEM] ' . $text,
            'identite_masquee' => true,
            'lu' => false,
        ]);

        // Diffuser en temps réel sur les WebSockets (Pusher)
        broadcast(new \App\Events\MessageSentEvent($message))->toOthers();

        return $message;
    }
}
