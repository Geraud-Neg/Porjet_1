<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Avis;
use App\Models\Contrat;
use App\Models\Reservation;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /**
     * Enregistrer un nouvel avis
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reservation_id' => 'required|exists:reservations,id',
            'note' => 'required|integer|min:1|max:5',
            'commentaire' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $reservation = Reservation::with('contrat')->findOrFail($request->reservation_id);

        // 1. Vérifier que c'est bien le client de cette réservation
        if ($user->id !== $reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Seul le client peut laisser un avis.'], 403);
        }

        // 2. Vérifier que le contrat est bien terminé
        if (!$reservation->contrat || $reservation->contrat->statut !== 'termine') {
            return response()->json(['success' => false, 'message' => 'Vous ne pouvez laisser un avis que sur une prestation terminée.'], 400);
        }

        // 3. Vérifier si un avis n'existe pas déjà pour cette réservation
        $existingReview = Avis::where('reservation_id', $reservation->id)->first();
        if ($existingReview) {
            return response()->json(['success' => false, 'message' => 'Vous avez déjà laissé un avis pour cette prestation.'], 400);
        }

        // 4. Créer l'avis
        $avis = Avis::create([
            'reservation_id' => $reservation->id,
            'client_id' => $reservation->client_id,
            'artisan_id' => $reservation->artisan_id,
            'note' => $request->note,
            'commentaire' => $request->commentaire,
        ]);

        // 5. Notification Système pour l'artisan
        $systemMsgText = "⭐ Vous avez reçu un nouvel avis ({$request->note}/5) de la part de {$user->name}.";
        \App\Models\Message::sendSystemMessage($reservation, $systemMsgText);

        return response()->json([
            'success' => true,
            'message' => 'Merci pour votre avis !',
            'avis' => $avis
        ]);
    }

    /**
     * Liste des avis d'un artisan
     */
    public function artisanReviews($artisan_id)
    {
        $reviews = Avis::with('client:id,name')
            ->where('artisan_id', $artisan_id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'reviews' => $reviews
        ]);
    }
}
