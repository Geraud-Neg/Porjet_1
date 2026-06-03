<?php

namespace App\Services;

use App\Models\Artisan;

class BadgeCalculationService
{
    /**
     * Recalcule le niveau de badge d'un artisan en fonction de ses documents KYC validés.
     * 
     * Règles métier :
     * - Niveau 0 : Non vérifié (gris)
     * - Niveau 1 : "Artisan Reconnu" (Argent) -> CNI + selfie validés
     * - Niveau 2 : "Artisan Reconnu" (bronze) -> CNI + selfie validés + photos travaux (portfolio)
     * - Niveau 3 : "Artisan Confirmé" (or) -> CNI + diplôme/CQM + photos travaux (portfolio)
     */
    public function recalculateBadge(Artisan $artisan): void
    {
        // On récupère tous les documents validés de l'artisan
        $docs = $artisan->kycDocuments()->where('statut', 'valide')->get();

        $hasCni = $docs->whereIn('type_document', ['CNI', 'CIP', 'PASSEPORT', 'CNI_RECTO', 'CIP_RECTO'])->isNotEmpty();
        $hasSelfie = $docs->where('type_document', 'SELFIE')->isNotEmpty();
        $hasDiploma = $docs->where('type_document', 'DIPLOME')->isNotEmpty();
        
        // Le portfolio nécessite au moins 2 photos validées
        $portfolioCount = $docs->where('type_document', 'PORTFOLIO')->count();
        $hasPortfolio = $portfolioCount >= 2;

        $newBadgeLevel = 0;

        // Condition de base : CNI + Selfie
        if ($hasCni && $hasSelfie) {
            $newBadgeLevel = 1;

            if ($hasPortfolio) {
                $newBadgeLevel = 2;
                
                if ($hasDiploma) {
                    $newBadgeLevel = 3;
                }
            }
        }

        // Si le badge a changé, on le met à jour
        if ($artisan->badge_level !== $newBadgeLevel) {
            $artisan->update(['badge_level' => $newBadgeLevel]);
            
            // Notification de changement de statut
            $labels = [0 => 'Standard', 1 => 'Vérifié', 2 => 'Bronze', 3 => 'Or'];
            $newLabel = $labels[$newBadgeLevel] ?? 'Inconnu';
            
            $artisan->user->notify(new \App\Notifications\GeneralNotification(
                "Changement de statut",
                "Félicitations ! Votre statut a été mis à jour : vous êtes maintenant un Artisan {$newLabel}.",
                $artisan->user->id,
                '/dashboard-artisan.html'
            ));
        }
    }
}
