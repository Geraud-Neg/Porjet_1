<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TicketGarantie;
use App\Models\Solde;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutoResolveDisputes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'disputes:auto-resolve';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clôture automatiquement les litiges si l\'artisan ne répond pas dans les 48h.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Début de la vérification des litiges sans réponse...");

        // Tickets en attente de réponse artisan mis à jour il y a plus de 48h
        $tickets = TicketGarantie::with(['reservation.clientUser', 'reservation.artisanUser', 'paiement', 'reservation.contrats'])
            ->where('statut', 'attente_reponse_artisan')
            ->where('updated_at', '<=', Carbon::now()->subHours(48))
            ->get();

        $count = 0;

        foreach ($tickets as $ticket) {
            DB::beginTransaction();
            try {
                // Verrouillage
                $lockedTicket = TicketGarantie::where('id', $ticket->id)->lockForUpdate()->first();

                if ($lockedTicket->statut !== 'attente_reponse_artisan') {
                    DB::rollBack();
                    continue;
                }

                $contrat = $lockedTicket->reservation->contrats->last();
                $paiement = $lockedTicket->paiement;
                
                $montantTotal = $paiement ? $paiement->montant_total : ($contrat ? $contrat->montant : 0);
                $montantArtisan = $paiement ? $paiement->montant_artisan : ($montantTotal * 0.85);

                $clientUser = $lockedTicket->reservation->clientUser;
                $artisanUser = $lockedTicket->reservation->artisanUser;

                $solde = Solde::firstOrCreate(['user_id' => $artisanUser->id, 'contexte' => 'artisan'], ['solde_disponible' => 0, 'solde_bloque' => 0]);

                // 1. Signaler l'artisan aux administrateurs (sans suspension automatique)
                $admins = \App\Models\User::whereHas('admin')->get();
                foreach ($admins as $admin) {
                    $admin->notify(new \App\Notifications\GeneralNotification(
                        "🚨 Artisan signalé (Non-réponse)", 
                        "L'artisan {$artisanUser->name} n'a pas répondu à un litige sous 48h. Remboursement auto effectué. Merci d'analyser son compte pour une éventuelle sanction.", 
                        $admin->id, 
                        '/admin-kyc.html'
                    ));
                }

                // 2. Mettre à jour le ticket
                $lockedTicket->update([
                    'statut' => 'rembourse',
                    'resolution' => 'L\'artisan n\'a pas repondu dans le delai imparti de 48h. Remboursement automatique effectué.',
                    'resolu_par' => null, // Système
                ]);

                // 3. Rembourser le client
                if ($paiement) {
                    if ($paiement->statut === 'bloque') {
                        $solde->decrement('solde_bloque', $montantTotal);
                    } elseif ($paiement->statut === 'libere') {
                        $solde->decrement('solde_disponible', $montantArtisan);
                    }
                    $paiement->update(['statut' => 'rembourse']);
                }
                
                if ($contrat && $contrat->statut !== 'termine') {
                    $contrat->update(['statut' => 'annule']);
                }

                // 4. Notifications
                if ($clientUser) {
                    $clientUser->notify(new \App\Notifications\GeneralNotification(
                        'Remboursement garantie', 
                        "L'artisan n'ayant pas répondu dans les 48h, nous avons mobilisé le fond de garantie en votre faveur.", 
                        $clientUser->id, 
                        '/dashboard-client.html'
                    ));
                }
                
                if ($artisanUser) {
                    $artisanUser->notify(new \App\Notifications\GeneralNotification(
                        'Signalement pour non-réponse', 
                        "Vous n'avez pas répondu au litige dans les 48h. Le client a été remboursé et votre compte a été signalé aux administrateurs pour analyse.", 
                        $artisanUser->id, 
                        '/dashboard-artisan.html'
                    ));
                }

                DB::commit();
                $count++;
                Log::info("Litige #{$lockedTicket->id} résolu automatiquement (Remboursement + Signalement artisan).");

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Erreur lors de la résolution automatique du litige #{$ticket->id} : " . $e->getMessage());
            }
        }

        $this->info("{$count} litige(s) clôturé(s) automatiquement.");
    }
}
