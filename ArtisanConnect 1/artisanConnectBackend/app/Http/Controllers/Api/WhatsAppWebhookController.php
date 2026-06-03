<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Twilio\Rest\Client;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function handleReply(Request $request)
    {
        // Twilio envoie les données en POST (form-urlencoded)
        $from = $request->input('From'); // ex: whatsapp:+229...
        $body = strtoupper(trim($request->input('Body'))); // "OUI" ou "NON"

        Log::info("Webhook Twilio reçu: Message de {$from} avec le contenu: {$body}");

        // Trouver la dernière réservation en attente pour simuler l'artisan (artisan_id = 2)
        // Normalement, on chercherait l'artisan par son numéro de téléphone lié à son compte
        $reservation = DB::table('reservations')
            ->where('status', 'en_attente_artisan')
            ->orderBy('id', 'desc')
            ->first();

        if (!$reservation) {
            Log::info("Aucune réservation en attente trouvée.");
            return response('OK', 200); // Toujours répondre 200 à Twilio
        }

        $newStatus = null;
        $replyMessage = "";

        if ($body === 'OUI' || $body === 'OUI ') {
            $newStatus = 'acceptee';
            $replyMessage = "✅ *Génial !* Vous avez accepté l'intervention.\nLe client vient d'être notifié pour effectuer le paiement sécurisé (montant total en escrow).\nNous vous recontacterons dès que le paiement sera sécurisé.";
        } elseif ($body === 'NON' || $body === 'NON ') {
            $newStatus = 'refusee';
            $replyMessage = "❌ *C'est noté.* Vous avez refusé cette demande d'intervention.\nLe client sera informé et réorienté vers un autre artisan.";
        } else {
            // Si la réponse n'est ni OUI ni NON
            $replyMessage = "⚠️ Je n'ai pas compris votre réponse. Veuillez répondre uniquement par *OUI* ou *NON*.";
        }

        // Si on a un nouveau statut, on met à jour la base de données
        if ($newStatus) {
            DB::table('reservations')
                ->where('id', $reservation->id)
                ->update([
                    'status' => $newStatus,
                    'artisan_comment' => $request->input('Body'),
                    'updated_at' => now(),
                ]);
            Log::info("Réservation {$reservation->id} mise à jour avec le statut: {$newStatus}");
        }

        // Répondre à l'artisan via Twilio
        try {
            $sid = env('TWILIO_SID');
            $token = env('TWILIO_TOKEN');
            $twilioFrom = env('TWILIO_WHATSAPP_FROM');

            if(!empty($sid) && !empty($token)) {
                $twilio = new Client($sid, $token);
                $twilio->messages->create(
                    $from, // On renvoie au numéro qui nous a écrit
                    [
                        "from" => $twilioFrom,
                        "body" => $replyMessage
                    ]
                );
            }
        } catch (\Exception $e) {
            Log::error("Erreur Twilio Webhook: " . $e->getMessage());
        }

        return response('OK', 200);
    }
}
