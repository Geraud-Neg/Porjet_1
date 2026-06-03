<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\Reservation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    /**
     * Récupère tous les messages d'une réservation spécifique
     */
    public function index(Request $request, $reservation_id)
    {
        $user = $request->user();
        $reservation = Reservation::findOrFail($reservation_id);

        // Sécurité : Seuls le client ou l'artisan de la réservation peuvent voir les messages
        if ($user->id !== $reservation->client_id && $user->id !== $reservation->artisan_id) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé à cette conversation.'], 403);
        }

        $messages = Message::where('reservation_id', $reservation_id)
                           ->orderBy('created_at', 'asc')
                           ->get();

        // Marquer comme lus les messages reçus par l'utilisateur actuel
        Message::where('reservation_id', $reservation_id)
               ->where('destinataire_id', $user->id)
               ->where('lu', false)
               ->update(['lu' => true]);

        return response()->json([
            'success' => true,
            'messages' => $messages
        ]);
    }

    /**
     * Envoyer un message dans le cadre d'une réservation
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reservation_id' => 'required|exists:reservations,id',
            'contenu' => 'nullable|string|max:2000',
            'file' => 'nullable|file|max:10240', // up to 10MB
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $reservation = Reservation::findOrFail($request->reservation_id);

        // Vérification des droits et détermination du destinataire
        if ($user->id === $reservation->client_id) {
            $destinataire_id = $reservation->artisan_id;
        } elseif ($user->id === $reservation->artisan_id) {
            $destinataire_id = $reservation->client_id;
        } else {
            return response()->json(['success' => false, 'message' => 'Vous ne faites pas partie de cette conversation.'], 403);
        }

        // L'identité est masquée tant que le contrat n'est pas payé ou terminé
        $hasPaidContract = $reservation->contrats()->whereIn('statut', ['paye', 'termine'])->exists();
        $identite_masquee = !$hasPaidContract;

        // If no text and no file -> validation error
        if (!$request->contenu && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'message' => 'Le message est vide.'], 422);
        }

        $messageContent = $request->contenu ?? '';

        // MODÉRATION AUTOMATIQUE (Anti-Fraude)
        // Si l'identité est masquée (contrat non payé), on bloque drastiquement numéros et emails
        if ($identite_masquee && $messageContent) {
            // Regex pour détecter les numéros de téléphone (ex: 97000000, +229 97 00 00 00, 97-00-00-00)
            $phoneRegex = '/(\+?\d{1,4}[\s-]?)?(\d{2}[\s-]?){3,4}\d{2}/';
            // Regex pour détecter les emails
            $emailRegex = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';

            if (preg_match($phoneRegex, $messageContent) || preg_match($emailRegex, $messageContent)) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Pour votre sécurité, le partage de numéros de téléphone ou d\'adresses email est bloqué tant que le contrat n\'est pas confirmé et sécurisé.'
                ], 403);
            }
        }

        // Handle optional file upload
        if ($request->hasFile('file')) {
            try {
                $file = $request->file('file');
                $path = $file->store('public/messages');
                $url = Storage::url($path);
                $filename = $file->getClientOriginalName();
                $mime = $file->getClientMimeType();

                // Store structured JSON in contenu so frontend can render file links/previews
                $messageContent = json_encode([
                    'text' => $messageContent,
                    'file' => $url,
                    'filename' => $filename,
                    'mime' => $mime,
                ]);
            } catch (\Throwable $e) {
                \Log::warning('File upload failed for message: ' . $e->getMessage());
            }
        }

        $message = Message::create([
            'reservation_id' => $reservation->id,
            'expediteur_id' => $user->id,
            'destinataire_id' => $destinataire_id,
            'contenu' => $messageContent,
            'identite_masquee' => $identite_masquee,
            'lu' => false,
        ]);

         // Notifier le destinataire
         $destinataire = \App\Models\User::find($destinataire_id);
         if ($destinataire) {
         $destinataire->notify(new \App\Notifications\NewMessageNotification($message));
    }

        // Déclencher l'événement Laravel Echo (Pusher) pour le temps réel
        broadcast(new \App\Events\MessageSentEvent($message))->toOthers();

        return response()->json([
            'success' => true,
            'message_data' => $message
        ]);
    }

    /**
     * Compte le nombre total de messages non lus pour l'utilisateur connecté
     */
    public function unreadCount(Request $request)
    {
        $count = Message::where('destinataire_id', $request->user()->id)
                        ->where('lu', false)
                        ->count();
        
        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    }
}
