<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class ReservationController extends Controller
{
    /**
     * Liste des réservations (filtrées par rôle)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Reservation::with(['artisanUser', 'clientUser', 'contrats']);
        $role = $request->query('role') ?: $request->input('role');

        if ($role === 'client') {
            if (!$user->isClient()) {
                return response()->json(['success' => false, 'message' => 'Profil client requis.'], 403);
            }

            $query->where('client_id', $user->id);
        } elseif ($role === 'artisan') {
            if (!$user->isArtisan()) {
                return response()->json(['success' => false, 'message' => 'Profil artisan requis.'], 403);
            }

            $query->where('artisan_id', $user->id);
        } elseif ($user->isArtisan()) {
            $query->where('artisan_id', $user->id);
        } else {
            $query->where('client_id', $user->id);
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    /**
     * Détails d'une réservation avec contrats
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $reservation = Reservation::with(['artisanUser', 'clientUser', 'contrats.contrePropositions', 'messages'])
            ->findOrFail($id);

        if ($user->id !== $reservation->artisan_id && $user->id !== $reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé.'], 403);
        }

        return response()->json(['success' => true, 'reservation' => $reservation]);
    }

    /**
     * Création d'une réservation (Demande de devis initiale)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'artisan_id' => 'required|exists:artisans,user_id',
            'problem_description' => 'required|string',
            'address_city' => 'required|string',
            'address_street' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $artisan = \App\Models\Artisan::where('user_id', $request->artisan_id)->first();
        if (!$artisan || $artisan->kyc_status !== 'verified' || $artisan->badge_level < 1) {
            return response()->json(['success' => false, 'message' => 'Cet artisan n\'est pas certifié ou n\'est plus disponible pour recevoir des réservations.'], 400);
        }

        // Vérifier s'il existe déjà une réservation/discussion non terminée entre ce client et cet artisan
        \App\Models\Client::firstOrCreate(['user_id' => $request->user()->id]);
        \App\Models\Solde::firstOrCreate(
            ['user_id' => $request->user()->id, 'contexte' => 'client'],
            ['solde_disponible' => 0, 'solde_bloque' => 0]
        );

        $existingReservation = Reservation::where('client_id', $request->user()->id)
            ->where('artisan_id', $request->artisan_id)
            ->whereIn('statut', ['en_attente', 'confirmee', 'en_cours']) 
            ->first();

        if ($existingReservation) {
            return response()->json([
                'success' => true,
                'message' => 'Discussion existante récupérée.',
                'reservation' => $existingReservation
            ]);
        }

        $reservation = Reservation::create([
            'client_id' => $request->user()->id,
            'artisan_id' => $request->artisan_id,
            'address_street' => $request->address_street,
            'address_city' => $request->address_city,
            'problem_description' => $request->problem_description,
            'booking_date' => $request->booking_date ?? now()->addDays(1),
            'booking_time' => $request->booking_time ?? '09:00',
            'statut' => 'en_attente',
            'price_total' => 0, 
        ]);

        // 1. Message système + 2. Notification interne + 3. Push notification
        $this->notifyArtisanNewBooking($reservation, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Demande envoyée avec succès !',
            'reservation' => $reservation
        ]);
    }

    /**
     * Mise à jour du statut
     */
    public function updateStatus(Request $request, $id)
    {
        $reservation = Reservation::findOrFail($id);
        $user = $request->user();

        // Sécurité
        if ($user->id !== $reservation->artisan_id && $user->id !== $reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé.'], 403);
        }

        $reservation->update(['status' => $request->status]);

        return response()->json(['success' => true, 'message' => 'Statut mis à jour.']);
    }

    /**
     * Envoie les 3 notifications après création d'une réservation :
     * 1. Message système dans la messagerie (fil de discussion)
     * 2. Notification interne + broadcast (cloche du dashboard)
     * 3. Push notification (notification navigateur)
     */
    private function notifyArtisanNewBooking(Reservation $reservation, $client)
    {
        try {
            $artisanUser = $reservation->artisanUser;
            if (!$artisanUser) return;

            $clientName = $client->name ?? 'Un client';
            $city       = $reservation->address_city ?? 'Non précisée';
            $date       = $reservation->booking_date
                            ? \Carbon\Carbon::parse($reservation->booking_date)->translatedFormat('d F Y')
                            : 'À confirmer';
            $time       = $reservation->booking_time ?? '–';
            $desc       = $reservation->problem_description ?? '–';

            // ── 1. MESSAGE SYSTÈME dans la messagerie ────────────────────────
            $systemText = "📋 Nouvelle demande de réservation\n"
                        . "👤 Client : {$clientName}\n"
                        . "📅 Date souhaitée : {$date}\n"
                        . "🕐 Créneau : {$time}\n"
                        . "📍 Ville : {$city}\n"
                        . "🔧 Description : {$desc}\n\n"
                        . "Veuillez répondre à ce client pour proposer votre devis.";

            \App\Models\Message::sendSystemMessage($reservation, $systemText);

            // ── 2. NOTIFICATION INTERNE + BROADCAST + 3. PUSH NOTIFICATION ───
            $notifTitle   = "📬 Nouvelle demande de {$clientName}";
            $notifMessage = "Un client souhaite vos services pour : {$desc}. Répondez pour proposer un devis.";
            $notifUrl     = '/dashboard-artisan.html#messages';

            $artisanUser->notify(new \App\Notifications\GeneralNotification(
                $notifTitle,
                $notifMessage,
                $artisanUser->id,
                $notifUrl,
                $reservation->id
            ));

        } catch (\Exception $e) {
            \Log::error('Erreur notification nouvelle réservation: ' . $e->getMessage());
        }
    }
}
