<?php

namespace App\Console\Commands;

use App\Mail\ContractExpiredMail;
use App\Models\Contrat;
use App\Notifications\GeneralNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ExpireUnpaidContracts extends Command
{
    /**
     * Signature de la commande Artisan.
     */
    protected $signature = 'contract:expire';

    /**
     * Description de la commande.
     */
    protected $description = 'Expire automatiquement les contrats acceptés mais non payés après 48 heures.';

    /**
     * Point d'entrée de la commande.
     */
    public function handle(): int
    {
        $this->info('🕐 Vérification des contrats en attente de paiement...');
        $count = 0;

        // Tous les contrats au statut 'accepted' dont la date d'expiration est passée
        // ET qui n'ont pas encore de paiement 'bloqué' ou 'libere'
        $contratsExpires = Contrat::with([
            'reservation.clientUser',
            'reservation.artisanUser',
        ])
            ->where('statut', 'accepted')
            ->where('date_expiration_depot', '<=', Carbon::now())
            ->whereDoesntHave('paiement', function ($q) {
                $q->whereIn('statut', ['bloque', 'libere', 'complete']);
            })
            ->get();

        if ($contratsExpires->isNotEmpty()) {
            $admins = \App\Models\User::whereHas('admin')->get();
            
            foreach ($contratsExpires as $contrat) {
                $ref = 'CTR-' . str_pad($contrat->id, 6, '0', STR_PAD_LEFT);
                DB::beginTransaction();
                try {
                    // ── 1. Expirer le contrat ─────────────────────────────────────────
                    $contrat->update(['statut' => 'expired']);

                    // ── 2. Repasser la réservation en "annulée" ───────────────────────
                    if ($contrat->reservation) {
                        $contrat->reservation->update(['statut' => 'annulee']);
                    }

                    // ── 3. Message Système dans la conversation ───────────────────────
                    \App\Models\Message::sendSystemMessage(
                        $contrat->reservation,
                        "⚠️ Ce contrat a été automatiquement expiré car le paiement n'a pas été effectué dans le délai de 48 heures. La réservation est annulée."
                    );

                    $client  = $contrat->reservation->clientUser;
                    $artisan = $contrat->reservation->artisanUser;
                    // ── 4a. Notification & Email → Client ─────────────────────────────
                    if ($client) {
                        $client->notify(new GeneralNotification(
                            "Contrat expiré",
                            "Votre contrat {$ref} a expiré car le paiement n'a pas été reçu dans les 48h.",
                            $client->id,
                            '/dashboard-client.html',
                            $contrat->reservation_id
                        ));
                    }

                    // ── 4b. Notification & Email → Artisan ────────────────────────────
                    if ($artisan) {
                        $artisan->notify(new GeneralNotification(
                            "Contrat expiré",
                            "Le contrat {$ref} avec {$client->name} a expiré (dépôt non reçu).",
                            $artisan->id,
                            '/dashboard-artisan.html',
                            $contrat->reservation_id
                        ));
                    }

                    // ── 4c. Notification → Admins ─────────────────────────────────────
                    foreach ($admins as $admin) {
                        $admin->notify(new GeneralNotification(
                            "Alerte Expiration",
                            "Le contrat {$ref} (#{$contrat->id}) entre {$client->name} et {$artisan->name} a expiré.",
                            $admin->id,
                            '/admin-kyc.html'
                        ));
                    }

                    DB::commit();
                    $count++;
                    $this->line("  ✔ Contrat #{$contrat->id} expiré.");

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("contract:expire — Erreur sur contrat #{$contrat->id} : " . $e->getMessage());
                }
            }
        }

        // ── 5. Relances automatiques (24h avant expiration) ───────────────────
        $this->info('🕐 Envoi des relances pour les contrats expirant bientôt...');
        $bientotExpires = Contrat::where('statut', 'accepted')
            ->whereBetween('date_expiration_depot', [Carbon::now(), Carbon::now()->addHours(24)])
            ->whereDoesntHave('paiement')
            ->get();

        foreach ($bientotExpires as $contrat) {
            $client = $contrat->reservation->clientUser;
            if ($client) {
                $ref = 'CTR-' . str_pad($contrat->id, 6, '0', STR_PAD_LEFT);
                $client->notify(new GeneralNotification(
                    "Rappel Paiement",
                    "Dernière relance : votre contrat {$ref} expire dans moins de 24h. Payez le dépôt pour commencer.",
                    $client->id,
                    '/dashboard-client.html',
                    $contrat->reservation_id
                ));
            }
        }

        $this->info("✅ {$count} contrat(s) expiré(s) et relances envoyées.");
        return self::SUCCESS;
    }
}
