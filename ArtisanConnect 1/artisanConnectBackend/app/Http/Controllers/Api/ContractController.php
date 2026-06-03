<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Contrat;
use App\Models\Reservation;
use App\Models\ContreProposition;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Solde;
use App\Models\Paiement;
use App\Models\User;
use App\Mail\WorkStatusMail;
use App\Notifications\GeneralNotification;
use App\Services\ContractQuotaService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ContractController extends Controller
{
    /**
     * L'artisan crée une proposition de contrat suite à une réservation
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reservation_id' => 'required|exists:reservations,id',
            'montant' => 'required|numeric|min:1000',
            'delai_jours' => 'required|integer|min:1',
            'scope_travaux' => 'required|string',
            'commentaire' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $reservation = Reservation::findOrFail($request->reservation_id);

        // Vérifier que c'est bien l'artisan de la réservation
        if ($request->user()->id !== $reservation->artisan_id) {
            return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
        }

        // ── Vérification du quota de contrats actifs (selon badge) ───────────
        $artisanProfile = \App\Models\Artisan::where('user_id', $request->user()->id)->first();
        if ($artisanProfile) {
            $quotaCheck = app(ContractQuotaService::class)->canAcceptNewContract($artisanProfile);
            if (!$quotaCheck['allowed']) {
                return response()->json([
                    'success' => false,
                    'message' => $quotaCheck['message'],
                    'quota'   => [
                        'current' => $quotaCheck['current'],
                        'max'     => $quotaCheck['quota'],
                        'badge'   => $quotaCheck['badge'],
                    ],
                ], 403);
            }
        }

        $contrat = Contrat::create([
            'reservation_id' => $reservation->id,
            'scope_travaux' => $request->scope_travaux,
            'montant' => $request->montant,
            'delai_jours' => $request->delai_jours,
            'commentaire' => $request->commentaire,
            'statut' => 'pending', 
            'date_expiration_depot' => now()->addDays(7), // Le devis expire dans 7 jours si non accepté
        ]);

        // Message Système
        $montantFormate = number_format($request->montant, 0, ',', ' ');
        \App\Models\Message::sendSystemMessage($reservation, "Un devis de {$montantFormate} FCFA a été soumis. Veuillez l'examiner.");

        // Notification Push & Email au Client
        $client = $reservation->clientUser;
        if ($client) {
            $client->notify(new GeneralNotification("Nouveau devis reçu", "L'artisan a soumis un devis de {$montantFormate} FCFA.", $client->id, '/dashboard-client.html', $reservation->id));
            Mail::to($client->email)->send(new WorkStatusMail($contrat, 'proposal', 'client'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Proposition de contrat envoyée au client.',
            'contrat' => $contrat
        ]);
    }

    /**
     * Liste des contrats de l'utilisateur
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Contrat::with(['reservation']);

        // Filtrage selon le rôle (on suppose que le contrat a accès à la résa qui a les IDs)
        $query->whereHas('reservation', function($q) use ($user) {
            $q->where('client_id', $user->id)->orWhere('artisan_id', $user->id);
        });

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    /**
     * Accepter un contrat (Bon pour accord)
     */
    public function accept(Request $request, $id)
    {
        $contrat = Contrat::with(['reservation.clientUser', 'reservation.artisanUser'])->findOrFail($id);
        $reservation = $contrat->reservation;
        $user = $request->user();

        // Seul le client peut accepter le contrat initial
        if ($contrat->statut === 'pending' && $user->id !== $reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Seul le client peut accepter ce devis.'], 403);
        }

        // Dans le nouveau flux, 'accepted' signifie signé mais pas encore payé
        // date_expiration_depot = 48h à partir de maintenant (le client doit payer dans ce délai)
        $contrat->update([
            'statut'                => 'accepted',
            'date_conclusion'       => now(),
            'date_expiration_depot' => now()->addHours(48),
        ]);

        // Message Système
        \App\Models\Message::sendSystemMessage($reservation, "Le contrat a été accepté par le client. En attente du paiement sécurisé (Escrow) pour démarrer les travaux.");

        try {
            // 1. Dispatcher le Job pour générer le PDF et envoyer l'email en arrière-plan
            \App\Jobs\GenerateAndSendContractPdf::dispatch($contrat);

            // 2. Mettre à jour la réservation
            $reservation->update(['statut' => 'confirmee']);

            return response()->json([
                'success' => true,
                'message' => 'Vous avez accepté un nouveau contrat. Le PDF est en cours de génération et sera envoyé par email sous peu.',
                'contrat' => $contrat
            ]);

        } catch (\Exception $e) {
            Log::error("Accept Error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur technique : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Négocier/Discuter (Le client demande une révision du devis)
     */
    public function reject(Request $request, $id)
    {
        $contrat = Contrat::with(['reservation'])->findOrFail($id);
        $user = $request->user();

        if ($user->id !== $contrat->reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé.'], 403);
        }

        // On marque comme refusé pour permettre à l'artisan d'en renvoyer un
        $contrat->update(['statut' => 'refused']);
        
        // On repasse la réservation en "en_attente" pour que le bouton "Envoyer un devis" réapparaisse
        $contrat->reservation->update(['statut' => 'en_attente']);

        return response()->json([
            'success' => true,
            'message' => 'Demande de discussion envoyée. L\'artisan peut maintenant vous proposer un nouveau devis.'
        ]);
    }

    /**
     * L'artisan notifie le début des travaux
     */
    public function startWork(Request $request, $id)
    {
        $contrat = Contrat::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $contrat->reservation->artisan_id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé.'], 403);
        }

        if ($contrat->statut !== 'paye') {
            return response()->json(['success' => false, 'message' => 'Le paiement doit être effectué avant de démarrer.'], 400);
        }

        $contrat->update(['statut' => 'active']); // 'active' signifie maintenant 'en cours'

        // Notifications
        $client = $contrat->reservation->clientUser;
        if ($client) {
            $client->notify(new GeneralNotification("Travaux démarrés", "L'artisan a commencé les travaux pour votre mission.", $client->id, '/dashboard-client.html', $contrat->reservation_id));
            Mail::to($client->email)->send(new WorkStatusMail($contrat, 'started', 'client'));
        }
        
        \App\Models\Message::sendSystemMessage($contrat->reservation, "L'artisan a officiellement démarré les travaux.");

        return response()->json([
            'success' => true,
            'message' => 'Travaux démarrés ! Le client a été notifié.'
        ]);
    }
    

    /**
     * Faire une contre-proposition
     */
    public function counterPropose(Request $request, $id)
    {
        $contrat = Contrat::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'nouveau_montant' => 'required|numeric|min:1000',
            'nouvelle_date_fin' => 'required|date',
            'commentaire' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $contreProp = ContreProposition::create([
            'contrat_id' => $contrat->id,
            'expediteur_id' => $request->user()->id,
            'nouveau_montant' => $request->nouveau_montant,
            'nouvelle_date_fin' => $request->nouvelle_date_fin,
            'commentaire' => $request->commentaire,
            'statut' => 'en_attente',
        ]);

        // On change le statut du contrat pour refléter qu'une négo est en cours
        $nouveauStatut = ($request->user()->id === $contrat->client_id) ? 'en_attente_artisan' : 'en_attente_client';
        $contrat->update(['statut' => $nouveauStatut]);

        return response()->json([
            'success' => true,
            'message' => 'Contre-proposition envoyée.',
            'contre_proposition' => $contreProp
        ]);
    }

    /**
     * L'artisan signale que la prestation est terminée
     */
    public function markAsFinished(Request $request, $id)
    {
        $contrat = Contrat::findOrFail($id);
        $user = $request->user();

        // Seul l'artisan lié au contrat peut faire ça
        if ($user->id !== $contrat->reservation->artisan_id) {
            return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
        }

        if ($contrat->statut !== 'active' && $contrat->statut !== 'paye') {
            return response()->json(['success' => false, 'message' => 'Le contrat doit être actif ou payé pour être marqué comme terminé.'], 400);
        }

        // Génération d'un code à 4 chiffres sécurisé
        $code = str_pad(random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $contrat->update([
            'statut' => 'pending_validation',
            'validation_code' => Hash::make($code)
        ]);

        // Message Système : Annonce de fin de travaux
        \App\Models\Message::sendSystemMessage($contrat->reservation, "L'artisan a déclaré les travaux terminés. Un code PIN de validation a été envoyé au client par email.");

        // Envoyer le code au client par email uniquement (pas dans l'API)
        $client = $contrat->reservation->clientUser;
        if ($client) {
            $client->notify(new GeneralNotification("Travaux terminés", "L'artisan a terminé sa mission. Veuillez valider avec le code reçu par email.", $client->id, '/dashboard-client.html', $contrat->reservation_id));
            Mail::to($client->email)->send(new WorkStatusMail($contrat, 'finished', 'client', $code));
        }

        return response()->json([
            'success' => true,
            'message' => 'Travaux marqués comme terminés. Le code de validation a été envoyé au client par email.',
        ]);
    }

    /**
     * Le client débloque une partie des fonds en cours de prestation (ex: achat matériel)
     */
    public function releasePartialFunds(Request $request, $id)
    {
        $contrat = Contrat::findOrFail($id);
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'montant' => 'required|numeric|min:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        if ($user->id !== $contrat->reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Seul le client peut debloquer des fonds.'], 403);
        }

        $montant = (float) $request->montant;

        DB::beginTransaction();
        try {
            $paiement = Paiement::where('contrat_id', $contrat->id)
                ->where('statut', 'bloque')
                ->lockForUpdate()
                ->first();

            if (!$paiement) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Aucun paiement bloque trouve pour ce contrat.'], 400);
            }

            $soldeArtisan = Solde::where('user_id', $contrat->reservation->artisan_id)
                ->where('contexte', 'artisan')
                ->lockForUpdate()
                ->first();

            if (!$soldeArtisan || $soldeArtisan->solde_bloque < $montant) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Montant bloque insuffisant.'], 400);
            }

            $commissionTotal = (float) $paiement->montant_commission;
            $dejaLibere = (float) ($paiement->montant_libere ?? 0);
            $resteBrutContrat = max(0, (float) $paiement->montant_total - $dejaLibere);
            $maxAllowed = max(0, $resteBrutContrat - $commissionTotal);

            if ($montant > $maxAllowed) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Montant trop eleve. Le deblocage partiel maximum autorise est de {$maxAllowed} FCFA pour preserver la commission de la plateforme."
                ], 400);
            }

            $soldeArtisan->decrement('solde_bloque', $montant);
            $soldeArtisan->increment('solde_disponible', $montant);
            $paiement->increment('montant_libere', $montant);

            DB::commit();
            return response()->json(['success' => true, 'message' => "Montant de {$montant} FCFA debloque avec succes pour l'artisan."]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Erreur technique lors du deblocage.'], 500);
        }
    }
    /**
     * Le client confirme que les travaux sont terminés (Solde final)
     */
    public function completeWork(Request $request, $id)
    {
        $contrat = Contrat::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $contrat->reservation->client_id) {
            return response()->json(['success' => false, 'message' => 'Seul le client peut valider la fin des travaux.'], 403);
        }

        // Verification du code de validation (hashé)
        if (!$request->has('validation_code') || !Hash::check($request->validation_code, $contrat->validation_code)) {
            return response()->json(['success' => false, 'message' => 'Le code de validation est incorrect.'], 422);
        }

        // On peut valider si c'est payé OU déjà signalé comme terminé par l'artisan
        if (!in_array($contrat->statut, ['paye', 'pending_validation'])) {
            return response()->json(['success' => false, 'message' => 'Le contrat n\'est pas dans un état validable.'], 400);
        }

        DB::beginTransaction();
        try {
            // Verrouillage pessimiste pour empêcher une exécution simultanée avec l'AutoReleaseEscrow
            $lockedContrat = Contrat::where('id', $id)->lockForUpdate()->first();
            
            if (!in_array($lockedContrat->statut, ['paye', 'pending_validation'])) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Le contrat n\'est pas dans un état validable.'], 400);
            }

            // 1. Mise à jour du contrat
            $lockedContrat->update(['statut' => 'termine']);

            // 2. Transfert du reste des fonds du paiement lie a ce contrat
            $paiement = Paiement::where('contrat_id', $lockedContrat->id)
                ->where('statut', 'bloque')
                ->lockForUpdate()
                ->first();

            if (!$paiement) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Aucun paiement bloque trouve pour ce contrat.'], 400);
            }

            $soldeArtisan = Solde::where('user_id', $lockedContrat->reservation->artisan_id)
                ->where('contexte', 'artisan')
                ->lockForUpdate()
                ->first();

            $dejaLibere = (float) ($paiement->montant_libere ?? 0);
            $montantRestant = max(0, (float) $paiement->montant_total - $dejaLibere);
            $commission = (float) $paiement->montant_commission;
            $commissionRestante = min($montantRestant, $commission);
            $montantNet = max(0, $montantRestant - $commissionRestante);

            if (!$soldeArtisan || $soldeArtisan->solde_bloque < $montantRestant) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Solde bloque insuffisant pour ce contrat.'], 400);
            }

            if ($montantRestant > 0) {
                $soldeArtisan->decrement('solde_bloque', $montantRestant);
                $soldeArtisan->increment('solde_disponible', $montantNet);
            }

            $paiement->update([
                'montant_libere' => (float) $paiement->montant_total,
                'statut' => 'libere',
            ]);
            // La commission est conservee dans paiements.montant_commission.
            // Pas de table commissions dediee dans ce schema.

            // 3. Création du Ticket de Garantie (48h)
            \App\Models\TicketGarantie::create([
                'reservation_id' => $contrat->reservation_id,
                'paiement_id' => $paiement->id,
                'statut' => 'actif',
                'date_expiration' => now()->addHours(48),
            ]);

            // 4. Message Système : Confirmation de libération
            $montantNetFormate = number_format($montantNet, 0, ',', ' ');
            \App\Models\Message::sendSystemMessage(
                $contrat->reservation, 
                "Votre mission est terminée. Félicitations ! Le paiement de {$montantNetFormate} FCFA a été libéré sur le solde de l'artisan."
            );

            // 5. Notifications & Facture Finale
            $client = $contrat->reservation->clientUser;
            $artisan = $contrat->reservation->artisanUser;

            // Génération de la Facture Finale PDF pour le client
            try {
                $pdfInvoice = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', [
                    'contrat' => $contrat,
                    'client' => $client,
                    'artisan' => $artisan
                ]);
                $invoiceData = $pdfInvoice->output();

                // Envoi de la facture au client
                Mail::to($client->email)->send(new \App\Mail\ContractValidatedMail($contrat, $invoiceData, 'client'));
            } catch (\Throwable $e) {
                Log::error("Erreur génération facture PDF: " . $e->getMessage());
            }

            if ($artisan) {
                $artisan->notify(new GeneralNotification("Mission terminée", "Votre mission est terminée. Félicitations !", $artisan->id, '/dashboard-artisan.html', $contrat->reservation_id));
                try {
                    Mail::to($artisan->email)->send(new WorkStatusMail($contrat, 'validated', 'artisan'));
                } catch (\Throwable $e) {
                    Log::warning("Erreur envoi email validation artisan: " . $e->getMessage());
                }
            }

            DB::commit();
            return response()->json([
                'success' => true, 
                'message' => 'Travaux validés ! Le solde final a été versé à l\'artisan.',
                'reservation_id' => $contrat->reservation_id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Completion Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de la validation : ' . $e->getMessage()], 500);
        }
    }

        /**
     * Le client ou l'artisan lie au contrat signale un litige.
     */
    public function reportDispute(Request $request, $id)
    {
        $contrat = Contrat::with(['reservation.clientUser', 'reservation.artisanUser'])->findOrFail($id);
        $user = $request->user();
        $reservation = $contrat->reservation;

        $isClient = $user->id === $reservation->client_id;
        $isArtisan = $user->id === $reservation->artisan_id;

        if (!$isClient && !$isArtisan) {
            return response()->json(['success' => false, 'message' => 'Vous ne pouvez pas signaler un litige sur ce contrat.'], 403);
        }

        $request->validate([
            'motif' => 'required|string|min:10',
            'preuves' => 'nullable|array|max:3',
            'preuves.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $openedBy = $isArtisan ? 'artisan' : 'client';
        $openedByLabel = $isArtisan ? "l'artisan" : 'le client';
        $otherUser = $isArtisan ? $reservation->clientUser : $reservation->artisanUser;

        $ticket = \App\Models\TicketGarantie::where('reservation_id', $contrat->reservation_id)->first();
        $paiement = Paiement::where('contrat_id', $contrat->id)->first();

        if (!$paiement && $contrat->statut !== 'termine') {
            return response()->json(['success' => false, 'message' => 'Impossible d\'ouvrir un litige avant le paiement du contrat.'], 400);
        }

        if ($ticket && in_array($ticket->statut, ['litige_ouvert', 'attente_reponse_artisan'])) {
            return response()->json(['success' => false, 'message' => 'Un litige est deja ouvert sur ce contrat.'], 400);
        }

        if ($contrat->statut === 'termine' && $isArtisan) {
            return response()->json(['success' => false, 'message' => 'Ce contrat est deja cloture. Contactez le support si une anomalie persiste.'], 400);
        }

        // Cas 1: contrat termine. Seul le client peut utiliser la garantie post-validation.
        if ($contrat->statut === 'termine') {
            if (!$ticket || $ticket->statut !== 'actif' || $ticket->date_expiration < now()) {
                return response()->json(['success' => false, 'message' => 'Impossible de signaler un litige : la periode de garantie a expire ou le contrat est clos.'], 400);
            }

            $preuves = $this->storeDisputeProofs($request, $contrat->id, $user->id);

            DB::beginTransaction();
            try {
                $ticket->update([
                    'statut' => 'attente_reponse_artisan',
                    'motif_litige' => $request->motif,
                    'opened_by' => $openedBy,
                    'opened_by_user_id' => $user->id,
                    'preuves' => $preuves ?: ($ticket->preuves ?? []),
                ]);

                \App\Models\Message::sendSystemMessage(
                    $reservation,
                    "LITIGE POST-VALIDATION : le client a signale un probleme sous garantie. L'artisan a 48h pour proposer une resolution amiable. Motif : " . $request->motif
                );

                if ($otherUser) {
                    $otherUser->notify(new \App\Notifications\GeneralNotification(
                        'Litige sous garantie ouvert',
                        'Le client a signale un probleme sur un contrat termine. Vous avez 48h pour repondre favorablement avant arbitrage.',
                        'dispute',
                        'Litige post-validation'
                    ));
                }

                $admins = \App\Models\User::whereHas('admin')->get();
                foreach ($admins as $admin) {
                    $admin->notify(new \App\Notifications\GeneralNotification(
                        'Nouveau litige post-validation',
                        "Contrat #{$id} : le client a ouvert un litige dans la periode de garantie.",
                        'dispute',
                        'Admin'
                    ));
                }

                Log::warning("LITIGE POST-VALIDATION OUVERT sur le contrat #{$id} par {$openedBy} #{$user->id}");

                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Litige signale avec succes. L\'artisan a 48h pour repondre.'
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()], 500);
            }
        }

        $preuves = $this->storeDisputeProofs($request, $contrat->id, $user->id);

        DB::beginTransaction();
        try {
            $contrat->update([
                'statut' => 'litige',
                'commentaire' => ($contrat->commentaire ? $contrat->commentaire . "\n" : "") . "[LITIGE {$openedBy}] " . $request->motif
            ]);

            $ticketData = [
                'statut' => 'litige_ouvert',
                'motif_litige' => $request->motif,
                'opened_by' => $openedBy,
                'opened_by_user_id' => $user->id,
                'preuves' => $preuves ?: ($ticket->preuves ?? []),
            ];

            if ($ticket) {
                $ticket->update($ticketData);
            } else {
                \App\Models\TicketGarantie::create(array_merge($ticketData, [
                    'reservation_id' => $contrat->reservation_id,
                    'paiement_id' => $paiement ? $paiement->id : null,
                    'date_expiration' => now()->addDays(7),
                ]));
            }

            \App\Models\Message::sendSystemMessage(
                $reservation,
                "UN LITIGE A ETE SIGNALE par {$openedByLabel}. La liberation des fonds est suspendue jusqu'a l'intervention d'un mediateur ArtisanConnect. Motif : " . $request->motif
            );

            if ($otherUser) {
                $otherUser->notify(new \App\Notifications\GeneralNotification(
                    'Litige signale',
                    ucfirst($openedByLabel) . ' a ouvert un litige sur cette mission. Les fonds sont bloques en attendant arbitrage.',
                    'dispute',
                    'Fonds geles'
                ));
            }

            $admins = \App\Models\User::whereHas('admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\GeneralNotification(
                    'Nouveau litige escrow',
                    "Contrat #{$id} : {$openedByLabel} a ouvert un litige. Arbitrage requis.",
                    'dispute',
                    'Admin'
                ));
            }

            Log::warning("LITIGE OUVERT sur le contrat #{$id} par {$openedBy} #{$user->id}");

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Litige signale avec succes. La liberation des fonds est gelee.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()], 500);
        }
    }

    private function storeDisputeProofs(Request $request, int $contractId, int $userId): array
    {
        if (!$request->hasFile('preuves')) {
            return [];
        }

        $stored = [];
        $folder = "disputes/contract_{$contractId}/user_{$userId}";

        foreach ($request->file('preuves') as $file) {
            $path = $file->store($folder, 'local');
            $stored[] = [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'uploaded_at' => now()->toISOString(),
            ];
        }

        return $stored;
    }

    public function serveDisputeProof(Request $request, $ticketId, $index)
    {
        $ticket = \App\Models\TicketGarantie::with('reservation')->findOrFail($ticketId);
        $user = $request->user();
        $reservation = $ticket->reservation;

        $isParticipant = $reservation && in_array($user->id, [$reservation->client_id, $reservation->artisan_id]);
        $isAdmin = method_exists($user, 'isAdmin') && $user->isAdmin();

        if (!$isParticipant && !$isAdmin) {
            abort(403, 'Non autorise.');
        }

        $preuves = $ticket->preuves ?? [];
        $proof = $preuves[(int) $index] ?? null;

        if (!$proof || empty($proof['path']) || !Storage::disk('local')->exists($proof['path'])) {
            abort(404, 'Fichier introuvable.');
        }

        return Storage::disk('local')->response($proof['path'], $proof['original_name'] ?? null);
    }
}
