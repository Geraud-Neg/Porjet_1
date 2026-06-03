<?php

namespace App\Services;

use App\Models\Artisan;
use App\Models\Contrat;

class ContractQuotaService
{
    /**
     * Quota de contrats actifs selon le badge_level de l'artisan.
     * badge_level = 0 → non visible, aucun contrat autorisé
     * badge_level = 1 → Bronze  → 1 contrat actif
     * badge_level = 2 → Argent  → 3 contrats actifs
     * badge_level = 3 → Or      → 5 contrats actifs
     */
    public const QUOTAS = [
        0 => 0,
        1 => 1,
        2 => 3,
        3 => 5,
    ];

    /**
     * Noms des badges affichés dans les messages d'erreur.
     */
    public const BADGE_NAMES = [
        0 => 'Non vérifié',
        1 => 'Bronze',
        2 => 'Argent',
        3 => 'Or',
    ];

    /**
     * Statuts de contrat considérés comme "actifs" (bloquent un slot du quota).
     */
    private const ACTIVE_STATUSES = [
        'pending',
        'accepted',
        'paye',
        'active',
        'pending_validation',
        'en_attente_client',
        'en_attente_artisan',
    ];

    /**
     * Retourne le quota maximum de contrats actifs pour un artisan.
     */
    public function getQuota(Artisan $artisan): int
    {
        return self::QUOTAS[$artisan->badge_level] ?? 0;
    }

    /**
     * Retourne le nombre de contrats actuellement actifs pour un artisan.
     */
    public function getActiveContractCount(Artisan $artisan): int
    {
        return Contrat::whereHas('reservation', fn($q) => $q->where('artisan_id', $artisan->user_id))
            ->whereIn('statut', self::ACTIVE_STATUSES)
            ->count();
    }

    /**
     * Vérifie si l'artisan peut accepter un nouveau contrat.
     *
     * @return array{allowed: bool, current: int, quota: int, badge: string, message: string}
     */
    public function canAcceptNewContract(Artisan $artisan): array
    {
        $quota   = $this->getQuota($artisan);
        $current = $this->getActiveContractCount($artisan);
        $badge   = self::BADGE_NAMES[$artisan->badge_level] ?? 'Inconnu';

        if ($quota === 0) {
            return [
                'allowed' => false,
                'current' => $current,
                'quota'   => $quota,
                'badge'   => $badge,
                'message' => "Votre profil n'est pas encore vérifié. Vous devez obtenir au minimum le badge Bronze pour recevoir des contrats.",
            ];
        }

        if ($current >= $quota) {
            $nextQuota  = $this->getNextQuotaInfo($artisan->badge_level);
            $nextMsg    = $nextQuota
                ? " Obtenez le badge {$nextQuota['name']} pour passer à {$nextQuota['quota']} contrats actifs."
                : '';

            return [
                'allowed' => false,
                'current' => $current,
                'quota'   => $quota,
                'badge'   => $badge,
                'message' => "Vous avez atteint votre quota de {$quota} contrat(s) actif(s) (badge {$badge}).{$nextMsg}",
            ];
        }

        return [
            'allowed' => true,
            'current' => $current,
            'quota'   => $quota,
            'badge'   => $badge,
            'message' => "OK — {$current}/{$quota} contrats actifs.",
        ];
    }

    /**
     * Retourne les infos du niveau suivant (pour encourager la progression).
     */
    private function getNextQuotaInfo(int $currentLevel): ?array
    {
        $nextLevel = $currentLevel + 1;
        if (!isset(self::QUOTAS[$nextLevel])) {
            return null;
        }

        return [
            'name'  => self::BADGE_NAMES[$nextLevel],
            'quota' => self::QUOTAS[$nextLevel],
        ];
    }
}
