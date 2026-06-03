<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PaymentSuccessMail;
use App\Models\Contrat;
use App\Models\Paiement;
use App\Models\Solde;
use App\Notifications\PaymentConfirmedNotification;
use FedaPay\FedaPay;
use FedaPay\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function __construct()
    {
        FedaPay::setApiKey(env('FEDAPAY_SECRET_KEY'));
        FedaPay::setEnvironment(env('FEDAPAY_ENVIRONMENT', 'sandbox'));
    }

    public function initPayment(Request $request)
    {
        $request->validate([
            'contrat_id' => 'required|exists:contrats,id',
        ]);

        $contrat = Contrat::with('clientUser')->findOrFail($request->contrat_id);

        if ($contrat->statut !== 'accepted') {
            return response()->json(['success' => false, 'message' => 'Le contrat doit etre accepte (signature faite) avant le paiement.'], 400);
        }

        try {
            $phone = preg_replace('/[^0-9]/', '', $contrat->clientUser->phone);
            if (str_starts_with($phone, '229') && strlen($phone) > 8) {
                $phone = substr($phone, 3);
            }

            $transaction = Transaction::create([
                'description' => 'Paiement Contrat #' . $contrat->id . ' - ArtisanConnect',
                'amount' => (int) round($contrat->montant),
                'currency' => ['iso' => 'XOF'],
                'callback_url' => route('payment.callback', ['contrat_id' => $contrat->id]),
                'customer' => [
                    'firstname' => $contrat->clientUser->name,
                    'email' => $contrat->clientUser->email,
                    'phone_number' => [
                        'number' => $phone,
                        'country' => 'bj',
                    ],
                ],
            ]);

            $token = $transaction->generateToken();
            $commission = round($contrat->montant * 0.15, 2);
            $montantArtisan = round($contrat->montant - $commission, 2);

            Paiement::updateOrCreate(
                [
                    'contrat_id' => $contrat->id,
                    'statut' => 'en_attente',
                ],
                [
                    'client_id' => $contrat->reservation->client_id ?? null,
                    'artisan_id' => $contrat->reservation->artisan_id ?? null,
                    'montant_total' => $contrat->montant,
                    'montant_commission' => $commission,
                    'montant_artisan' => $montantArtisan,
                    'montant_libere' => 0,
                    'fedapay_transaction_id' => $transaction->id,
                ]
            );

            return response()->json([
                'success' => true,
                'url' => $token->url,
            ]);
        } catch (\Exception $e) {
            Log::error('FedaPay Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de l\'initialisation du paiement : ' . $e->getMessage()], 500);
        }
    }

    /**
     * Vérifie la signature HMAC du webhook FedaPay
     */
    private function verifyFedaPaySignature(Request $request): bool
    {
        $signature = $request->header('X-FedaPay-Signature') ?? $request->header('x-fedapay-signature');
        $payload = $request->getContent();

        if (!$signature || !$payload) {
            Log::warning('Callback FedaPay: signature ou payload manquant');
            return false;
        }

        $secret = env('FEDAPAY_SECRET_KEY');
        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        // Comparaison en temps constant pour éviter les attaques timing
        return hash_equals($expectedSignature, $signature);
    }

    public function callback(Request $request)
    {
        // 1. Vérifier la signature HMAC du webhook
        if (!$this->verifyFedaPaySignature($request)) {
            // Fallback : essayer de récupérer la transaction directement depuis FedaPay
            // (certains environnements comme le sandbox ne transmettent pas la signature)
            $transactionId = $request->input('id');
            $contratId = $request->input('contrat_id');

            if (!$transactionId || !$contratId) {
                Log::warning('Callback FedaPay: paramètres manquants (id ou contrat_id)');
                return redirect()->away(env('APP_URL') . '/dashboard-client.html?payment=failed');
            }

            try {
                $transaction = Transaction::retrieve($transactionId);
            } catch (\Exception $e) {
                Log::error('Callback FedaPay: impossible de récupérer la transaction: ' . $e->getMessage());
                return redirect()->away(env('APP_URL') . '/dashboard-client.html?payment=failed');
            }

            // Vérification supplémentaire : le montant et le contrat doivent correspondre
            $contrat = Contrat::find($contratId);
            if (!$contrat) {
                Log::warning('Callback FedaPay: contrat #' . $contratId . ' introuvable');
                return redirect()->away(env('APP_URL') . '/dashboard-client.html?payment=failed');
            }

            // Vérifier que le montant de la transaction FedaPay correspond au montant du contrat
            if ((int) $transaction->amount !== (int) $contrat->montant) {
                Log::warning('Callback FedaPay: montant non concordant. Transaction: ' . $transaction->amount . ', Contrat: ' . $contrat->montant);
                return redirect()->away(env('APP_URL') . '/dashboard-client.html?payment=failed');
            }

            if ($transaction->status !== 'approved') {
                Log::info('Callback FedaPay: transaction non approuvée. Statut: ' . $transaction->status);
                return redirect()->away(env('APP_URL') . '/dashboard-client.html?payment=failed');
            }

            $this->processApprovedPayment($contrat, $transaction->id);
            return redirect()->away(env('APP_URL') . '/dashboard-client.html?payment=success');
        }

        // 2. Signature valide — traiter le webhook
        try {
            $payload = json_decode($request->getContent(), true);

            // FedaPay envoie un webhook avec l'événement "transaction.approved"
            $eventType = $payload['event'] ?? $payload['type'] ?? null;
            $transactionData = $payload['data'] ?? $payload['transaction'] ?? null;

            if (!$transactionData) {
                Log::warning('Callback FedaPay: webhook sans données de transaction');
                return response()->json(['success' => false, 'message' => 'Données manquantes'], 400);
            }

            $transactionId = $transactionData['id'] ?? $transactionData['transaction_id'] ?? null;
            $transactionStatus = $transactionData['status'] ?? 'unknown';

            $contratId = $request->input('contrat_id');

            // Récupérer le contrat depuis la description de la transaction si pas de contrat_id
            if (!$contratId) {
                $description = $transactionData['description'] ?? '';
                if (preg_match('/Contrat #(\d+)/', $description, $matches)) {
                    $contratId = (int) $matches[1];
                }
            }

            if (!$contratId || !$transactionId) {
                Log::warning('Callback FedaPay: impossible de déterminer le contrat ou la transaction');
                return response()->json(['success' => false, 'message' => 'Contrat ou transaction non identifié'], 400);
            }

            if ($transactionStatus !== 'approved') {
                Log::info('Callback FedaPay: transaction non approuvée. Statut: ' . $transactionStatus);
                return response()->json(['success' => false, 'message' => 'Transaction non approuvée'], 200);
            }

            $contrat = Contrat::find($contratId);
            if (!$contrat) {
                Log::warning('Callback FedaPay: contrat #' . $contratId . ' introuvable');
                return response()->json(['success' => false, 'message' => 'Contrat introuvable'], 404);
            }

            // Traitement en transaction DB avec verrouillage
            DB::beginTransaction();
            try {
                $lockedContrat = Contrat::where('id', $contratId)->lockForUpdate()->first();
                $paiement = Paiement::where('contrat_id', $contratId)
                    ->where('fedapay_transaction_id', $transactionId)
                    ->lockForUpdate()
                    ->first();

                // Vérifier que le paiement n'a pas déjà été traité (idempotence)
                if ($paiement && $paiement->statut === 'bloque') {
                    DB::rollBack();
                    Log::info('Callback FedaPay: paiement déjà traité (idempotent), contrat #' . $contratId);
                    return response()->json(['success' => true, 'message' => 'Déjà traité'], 200);
                }

                $this->processApprovedPayment($lockedContrat, $transactionId);

                // Mettre à jour le paiement avec verrou
                if ($paiement) {
                    $paiement->update(['statut' => 'bloque']);
                }

                // Ajouter à l'historique des webhooks
                try {
                    \App\Models\WebhookLog::create([
                        'source' => 'fedapay',
                        'event_type' => $eventType ?? 'transaction.approved',
                        'payload' => $payload,
                        'status' => 'processed',
                        'contrat_id' => $contratId,
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Erreur enregistrement webhook log: ' . $e->getMessage());
                }

                DB::commit();
                Log::info('Callback FedaPay: paiement traité avec succès pour le contrat #' . $contratId);

                return response()->json(['success' => true, 'message' => 'Paiement confirmé'], 200);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Callback FedaPay (transaction): ' . $e->getMessage());
                return response()->json(['success' => false, 'message' => 'Erreur interne'], 500);
            }
        } catch (\Exception $e) {
            Log::error('Callback FedaPay Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur serveur'], 500);
        }
    }

    /**
     * Traite le paiement approuvé (extraction de la logique commune)
     */
    private function processApprovedPayment(Contrat $contrat, string $transactionId): void
    {
        $existingPayment = Paiement::where('contrat_id', $contrat->id)
            ->where('fedapay_transaction_id', $transactionId)
            ->first();

        if ($existingPayment && in_array($existingPayment->statut, ['bloque', 'libere'], true)) {
            return;
        }
        // Mettre à jour le paiement
        Paiement::updateOrCreate(
            ['contrat_id' => $contrat->id, 'fedapay_transaction_id' => $transactionId],
            [
                'statut' => 'bloque',
                'client_id' => $contrat->reservation->client_id ?? null,
                'artisan_id' => $contrat->reservation->artisan_id ?? null,
                'montant_total' => $contrat->montant,
                'montant_commission' => round($contrat->montant * 0.15, 2),
                'montant_artisan' => round($contrat->montant * 0.85, 2),
                'montant_libere' => $existingPayment->montant_libere ?? 0,
            ]
        );

        // Mettre à jour le contrat
        $contrat->update(['statut' => 'paye']);

        // Alimenter l'escrow de l'artisan
        $soldeArtisan = Solde::where('user_id', $contrat->reservation->artisan_id)
            ->where('contexte', 'artisan')
            ->first();
        if ($soldeArtisan) {
            $soldeArtisan->increment('solde_bloque', $contrat->montant);
        }

        // Message système
        $montantFormate = number_format($contrat->montant, 0, ',', ' ');
        \App\Models\Message::sendSystemMessage(
            $contrat->reservation,
            "Votre paiement de {$montantFormate} FCFA a été confirmé. Les fonds sont sécurisés par l'Escrow ArtisanConnect."
        );

        // Notifications
        $client = $contrat->reservation->clientUser;
        $artisan = $contrat->reservation->artisanUser;

        if ($client) {
            $client->notify(new \App\Notifications\GeneralNotification(
                "Paiement confirmé",
                "Votre paiement de {$montantFormate} FCFA a été confirmé. Facture disponible.",
                $client->id,
                '/dashboard-client.html',
                $contrat->reservation_id
            ));
            Mail::to($client->email)->send(new PaymentSuccessMail($contrat, 'client'));
        }

        if ($artisan) {
            $artisan->notify(new \App\Notifications\GeneralNotification(
                "Paiement reçu",
                "Le paiement du client a été confirmé ({$montantFormate} FCFA en escrow). La mission peut démarrer.",
                $artisan->id,
                '/dashboard-artisan.html',
                $contrat->reservation_id
            ));
            Mail::to($artisan->email)->send(new PaymentSuccessMail($contrat, 'artisan'));
        }

        Log::info('Paiement FedaPay traité: contrat #' . $contrat->id . ', transaction: ' . $transactionId);
    }

    public function withdraw(Request $request)
    {
        $request->validate([
            'montant' => 'required|numeric|min:1000',
            'operateur' => 'required|string',
            'numero_telephone' => 'required|string',
        ]);

        $user = $request->user();
        $montant = $request->montant;

        // 1. Contrôle de litige actif avant retrait
        $litigeActif = \App\Models\TicketGarantie::whereHas('reservation', function($q) use ($user) {
            $q->where('artisan_id', $user->id);
        })->whereIn('statut', ['litige_ouvert', 'attente_reponse_artisan'])->exists();

        if ($litigeActif) {
            return response()->json(['success' => false, 'message' => 'Impossible de demander un retrait. Vous avez un litige actif en cours d\'arbitrage.'], 400);
        }

        $solde = Solde::where('user_id', $user->id)->where('contexte', 'artisan')->first();

        if (!$solde || $solde->solde_disponible < $montant) {
            return response()->json(['success' => false, 'message' => 'Solde disponible insuffisant.'], 400);
        }

        // 2. Délai de rétention de sécurité de 48h après la fin de la mission
        $recentContractsAmount = \App\Models\Contrat::where('statut', 'termine')
            ->whereHas('reservation', function($q) use ($user) {
                $q->where('artisan_id', $user->id);
            })
            ->where('updated_at', '>', \Carbon\Carbon::now()->subHours(48))
            ->get()
            ->sum(function($contrat) {
                $paiement = $contrat->paiement;
                return $paiement ? (float) $paiement->montant_artisan : (float) $contrat->montant * 0.85;
            });

        $disponibleApresHold = $solde->solde_disponible - $recentContractsAmount;
        if ($montant > $disponibleApresHold) {
            return response()->json([
                'success' => false,
                'message' => 'Une partie de votre solde (' . number_format($recentContractsAmount, 0, ',', ' ') . ' FCFA) est soumise à un délai de rétention de sécurité de 48h après la fin de la mission.'
            ], 400);
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $solde->decrement('solde_disponible', $montant);

            $retrait = \App\Models\Retrait::create([
                'user_id' => $user->id,
                'montant' => $montant,
                'operateur' => $request->operateur,
                'numero_telephone' => $request->numero_telephone,
                'statut' => 'en_attente',
            ]);

            try {
                $payout = \FedaPay\Payout::create([
                    'amount' => (int) $montant,
                    'currency' => ['iso' => 'XOF'],
                    'mode' => strtolower($request->operateur),
                    'customer' => [
                        'firstname' => $user->name,
                        'email' => $user->email,
                        'phone_number' => [
                            'number' => $request->numero_telephone,
                            'country' => 'bj',
                        ],
                    ],
                ]);

                $payout->sendNow();

                $retrait->update([
                    'fedapay_payout_id' => $payout->id,
                    'statut' => 'traite',
                ]);

                \Illuminate\Support\Facades\DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Demande de retrait enregistree avec succes. Les fonds seront transferes sur votre Mobile Money sous peu.',
                    'retrait' => $retrait,
                    'nouveau_solde' => $solde->fresh()->solde_disponible,
                ]);
            } catch (\Exception $e) {
                $solde->increment('solde_disponible', $montant);
                $retrait->update(['statut' => 'echoue']);

                \Illuminate\Support\Facades\DB::commit();
                Log::error('Withdrawal Payout Error: ' . $e->getMessage());

                return response()->json([
                    'success' => false,
                    'message' => 'Le transfert Mobile Money a echoue. Le montant a ete recridite sur le solde artisan.',
                ], 500);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            Log::error('Withdrawal Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur technique lors de la demande de retrait.'], 500);
        }
    }

    public function withdrawHistory(Request $request)
    {
        $user = $request->user();
        $retraits = \App\Models\Retrait::where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'retraits' => $retraits,
        ]);
    }
}
