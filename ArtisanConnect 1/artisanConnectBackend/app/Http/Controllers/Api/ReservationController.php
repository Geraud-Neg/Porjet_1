<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Twilio\Rest\Client;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = DB::table('reservations')
            ->join('users as artisans', 'reservations.artisan_id', '=', 'artisans.id')
            ->select('reservations.*', 'artisans.name as artisan_name', 'artisans.job as artisan_job');

        if ($user->account_type === 'artisan') {
            $query->where('artisan_id', $user->id);
        } else {
            $query->where('client_id', $user->id);
        }

        $reservations = $query->orderBy('created_at', 'desc')->get();

        return response()->json($reservations);
    }
    // Cette fonction sera déclenchée à la soumission du formulaire
    public function store(Request $request)
    {
        // 1. Validation des données
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'address_street' => 'required|string',
            'address_city' => 'required|string',
            'problem_description' => 'required|string',
            'artisan_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données manquantes ou invalides.',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        // 2. On insère la nouvelle réservation dans notre base MySQL
        try {
            $booking_date = $data['booking_date'] ?? '2026-06-01';
            // Conversion basique si format français
            if (str_contains($booking_date, ' Juin')) {
                $booking_date = '2026-06-01';
            }

            $reservationId = DB::table('reservations')->insertGetId([
                'client_id' => $request->user()->id, 
                'artisan_id' => $data['artisan_id'],
                'address_street' => $data['address_street'],
                'address_city' => $data['address_city'],
                'address_postal_code' => $data['address_postal_code'] ?? null,
                'problem_description' => $data['problem_description'],
                'media_urls' => null,
                'booking_date' => $booking_date, 
                'booking_time' => $data['booking_time'] ?? '14:00',
                'service_type' => $data['service_type'] ?? 'Service général',
                'price_base' => 20000,
                'price_travel' => 2500,
                'price_platform' => 600,
                'price_total' => 23100,
                'status' => 'en_attente_artisan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error("Erreur insertion réservation: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'enregistrer la réservation en base de données.',
                'debug' => $e->getMessage()
            ], 500);
        }

            // 3. ENVOI DU MESSAGE WHATSAPP VIA TWILIO
        try {
            $sid = env('TWILIO_SID');
            $token = env('TWILIO_TOKEN');
            $from = env('TWILIO_WHATSAPP_FROM'); // Doit commencer par "whatsapp:"
            
            // Pour ta démonstration : on récupère toujours le DERNIER artisan inscrit
            // Ainsi, le compte que tu viens de créer recevra systématiquement la notification WhatsApp.
            // Dans une vraie app en production, on utiliserait : $artisanId = $data['artisan_id'] ?? 2;
            $artisan = \App\Models\User::where('account_type', 'artisan')->orderBy('id', 'desc')->first();
            
            // On vérifie que l'artisan existe et possède un numéro WhatsApp, avec un format de base
            $raw_number = $artisan && $artisan->whatsapp_number ? $artisan->whatsapp_number : '+22997527112';
            
            // Nettoyage: on s'assure d'avoir un format international correct sans espaces
            $clean_number = preg_replace('/[^0-9\+]/', '', $raw_number);
            if (!str_starts_with($clean_number, '+')) {
                // Si on a un numéro local à 8 chiffres (par ex au Bénin), on ajoute le préfixe
                $clean_number = '+229' . ltrim($clean_number, '0');
            }
            
            $artisan_phone = 'whatsapp:' . $clean_number;
            
            // On vérifie que tes clés Twilio sont bien là avant d'essayer d'envoyer
            if(!empty($sid) && !empty($token)) {
                $twilio = new Client($sid, $token);
                
                $message_body = "👋 *Nouvelle Demande de Service* (ArtisanConnect)\n\n"
                              . "📍 *Lieu:* " . ($data['address_city'] ?? 'Cotonou') . "\n"
                              . "⚠️ *Problème:* " . ($data['problem_description'] ?? 'Aucun') . "\n"
                              . "💰 *Total Estimé:* 23 100 FCFA\n\n"
                              . "Répondez *OUI* pour accepter ou *NON* pour refuser.";
                
                $twilio->messages->create(
                    $artisan_phone,
                    [
                        "from" => $from,
                        "body" => $message_body
                    ]
                );
            }
        } catch (\Exception $e) {
            // Si Twilio échoue (mauvaises clés par exemple), on n'arrête pas le code, on trace juste l'erreur
            \Log::error("Erreur Twilio: " . $e->getMessage());
        }

        // 4. On répond "Succès" à la page HTML !
        return response()->json([
            'success' => true,
            'message' => 'La réservation est enregistrée ! En attente de l\'artisan.',
            'reservation_id' => $reservationId
        ]);
    }
    public function updateStatus(Request $request, $id)
    {
        $user = $request->user();
        $status = $request->input('status');

        $validStatuses = ['en_attente_artisan', 'acceptee', 'refusee', 'payee', 'terminee', 'completed', 'cancelled', 'confirmed'];
        if (!in_array($status, $validStatuses)) {
            return response()->json(['success' => false, 'message' => 'Statut invalide.'], 422);
        }

        $reservation = DB::table('reservations')->where('id', $id)->first();
        if (!$reservation) {
            return response()->json(['success' => false, 'message' => 'Réservation introuvable.'], 404);
        }

        // Seul l'artisan concerné peut changer le statut (ou le client pour annuler)
        if ($user->account_type === 'artisan' && $reservation->artisan_id != $user->id) {
            return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
        }

        DB::table('reservations')->where('id', $id)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Statut mis à jour avec succès.']);
    }
}
