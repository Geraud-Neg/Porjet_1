<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Contrat;
use App\Models\Solde;
use App\Models\Paiement;
use App\Models\TicketGarantie;
use App\Mail\WorkValidationReminderMail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AutoReleaseEscrow extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'escrow:auto-release';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Libère automatiquement les fonds séquestrés après 7 jours sans réponse du client.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Début de la vérification des escrows (Auto-release)...");

        // 1. Gérer les rappels à J+1 (24h)
        $this->handleReminders();

        // 2. Gérer la libération automatique à J+7 (168h)
        $this->handleAutoRelease();

        $this->info("Vérification terminée.");
    }

    private function handleReminders()
    {
        // Contrats 'pending_validation' mis à jour il y a entre 24h et 48h
        $contratsToRemind = Contrat::with(['reservation.clientUser', 'reservation.artisanUser'])
            ->where('statut', 'pending_validation')
            ->where('updated_at', '<=', Carbon::now()->subHours(24))
            ->where('updated_at', '>', Carbon::now()->subHours(48))
            ->get();

        foreach ($contratsToRemind as $contrat) {
            $client = $contrat->reservation->clientUser;
            if ($client) {
                Log::info("Envoi d'un rappel au client pour le contrat #{$contrat->id}");
                
                // 1. Notification interne (Push / DB)
                $client->notify(new \App\Notifications\GeneralNotification(
                    "Rappel : Validation des travaux",
                    "Les travaux du contrat #{$contrat->id} sont terminés. Sans action de votre part, les fonds seront automatiquement libérés sous peu.",
                    $client->id,
                    '/dashboard-client.html',
                    $contrat->reservation_id
                ));

                // 2. Email de rappel
                try {
                    Mail::to($client->email)->send(new WorkValidationReminderMail($contrat));
                } catch (\Exception $e) {
                    Log::warning("Erreur envoi email rappel validation: " . $e->getMessage());
                }
            }
        }

        $this->info(count($contratsToRemind) . " rappel(s) envoyé(s).");
    }

    private function handleAutoRelease()
    {
        // Contrats 'pending_validation' mis à jour il y a plus de 168h (7 jours)
        $contratsToRelease = Contrat::with(['reservation.clientUser', 'reservation.artisanUser'])
            ->where('statut', 'pending_validation')
            ->where('updated_at', '<=', Carbon::now()->subHours(168))
            ->where('statut', '!=', 'litige') // Sécurité supplémentaire
            ->get();

        $count = 0;

        foreach ($contratsToRelease as $unlockedContrat) {
            DB::beginTransaction();
            try {
                // Verrouillage pessimiste pour empêcher une exécution simultanée avec completeWork() par le client
                $contrat = Contrat::where('id', $unlockedContrat->id)->lockForUpdate()->first();

                // Si le statut a changé entre la sélection et le verrou, on annule
                if ($contrat->statut !== 'pending_validation') {
                    DB::rollBack();
                    continue;
                }

                // 1. Mettre à jour le contrat
                $contrat->update(['statut' => 'termine']);

                // 2. Transferer uniquement les fonds du paiement lie a ce contrat
                $paiement = Paiement::where('contrat_id', $contrat->id)
                    ->where('statut', 'bloque')
                    ->lockForUpdate()
                    ->first();

                if (!$paiement) {
                    DB::rollBack();
                    continue;
                }

                $soldeArtisan = Solde::where('user_id', $contrat->reservation->artisan_id)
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
                    Log::warning("Auto-release annulee: solde bloque insuffisant pour le contrat #{$contrat->id}");
                    continue;
                }

                if ($montantRestant > 0) {
                    $soldeArtisan->decrement('solde_bloque', $montantRestant);
                    $soldeArtisan->increment('solde_disponible', $montantNet);
                }

                $paiement->update([
                    'montant_libere' => (float) $paiement->montant_total,
                    'statut' => 'libere',
                ]);
                // 3. Créer Ticket de Garantie
                TicketGarantie::create([
                    'reservation_id' => $contrat->reservation_id,
                    'paiement_id' => $paiement->id,
                    'statut' => 'actif',
                    'date_expiration' => Carbon::now()->addHours(48),
                ]);

                // 4. Notifications
                Log::info("Libération auto (J+7) pour le contrat #{$contrat->id}");

                $client = $contrat->reservation->clientUser;
                $artisan = $contrat->reservation->artisanUser;

                if ($client) {
                    $client->notify(new \App\Notifications\GeneralNotification(
                        "Fonds libérés automatiquement",
                        "Le délai de révision de 7 jours est écoulé. Les fonds du contrat #{$contrat->id} ont été automatiquement libérés vers l'artisan. Un ticket de garantie de 48h est actif.",
                        $client->id,
                        '/dashboard-client.html',
                        $contrat->reservation_id
                    ));
                }

                if ($artisan) {
                    $artisan->notify(new \App\Notifications\GeneralNotification(
                        "Paiement reçu !",
                        "Les fonds du contrat #{$contrat->id} ont été libérés automatiquement et ajoutés à votre solde disponible. Bravo !",
                        $artisan->id,
                        '/dashboard-artisan.html',
                        $contrat->reservation_id
                    ));
                }

                // Message système dans la conversation
                \App\Models\Message::sendSystemMessage(
                    $contrat->reservation,
                    "✅ Les fonds ont été automatiquement libérés après 7 jours sans action du client. Un ticket de garantie de 48h est maintenant actif."
                );

                DB::commit();
                $count++;
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Erreur lors de la libération auto du contrat #{$contrat->id} : " . $e->getMessage());
            }
        }

        $this->info("{$count} contrat(s) libéré(s) automatiquement.");
    }
}
