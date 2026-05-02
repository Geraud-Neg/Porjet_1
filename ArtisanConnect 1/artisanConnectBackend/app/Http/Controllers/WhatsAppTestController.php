<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class WhatsAppTestController extends Controller
{
    public function sendTestMessage()
    {
        // On force les valeurs manuellement pour le test (remplace par tes vraies valeurs)
        $phoneId = '1141448775709774'; // Ton ID de numéro vu dans la console Meta
        $token = 'EAANRKog7kZCQBRTWkJvvsw58evMA6SIjdZBVblTGQcAKmIxHZAAsluTV2s0U3LZBJaSgJhVrUBNf68K75TwvoZCptenDA3GGziNK1BWSckQ5aGE0IsfyzvJBfHE3tmr3xsPfUC2t6639QkNEQwtR3isf6g3BiX4rf3OBEmZAZAS34IY26pZC4SO5o1QqkgZAKJyYeszhBFKZBAMJ0o0qWCZAZAZCIYDZAxqftjIoosnIzI0s5kiWxk2CqoZA5N1ZBnyrZB1ZCFhROxeFYIqgEabVfvmDVLr0ZCIDcaW'; // <-- COPIE ICI TON TOKEN ACTUEL (celui qui est temporaire)

        $to = '2290197527112';

        $response = Http::withToken($token)
            ->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'body' => 'Hello ArtisanConnect ! Test réussi avec succès.'
                ]
            ]);

        // On affiche le résultat et le code de la requête pour déboguer
        return [
            'status' => $response->status(),
            'body' => $response->json()
        ];
    }
}