<?php

namespace App\Mail;

use App\Models\Contrat;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContractExpiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public Contrat $contrat;
    public string  $role;

    /**
     * @param Contrat $contrat Le contrat expiré
     * @param string  $role    'client' ou 'artisan'
     */
    public function __construct(Contrat $contrat, string $role = 'client')
    {
        $this->contrat = $contrat;
        $this->role    = $role;
    }

    public function build(): static
    {
        $subject = 'Contrat expiré — Paiement non reçu (Réf: CTR-' . str_pad($this->contrat->id, 6, '0', STR_PAD_LEFT) . ')';

        return $this->subject($subject)->html($this->renderHtml());
    }

    private function renderHtml(): string
    {
        $clientName  = $this->contrat->reservation->clientUser->name  ?? 'Client';
        $artisanName = $this->contrat->reservation->artisanUser->name ?? 'Artisan';
        $montant     = number_format($this->contrat->montant, 0, ',', ' ') . ' FCFA';
        $refContrat  = 'CTR-' . str_pad($this->contrat->id, 6, '0', STR_PAD_LEFT);

        if ($this->role === 'client') {
            $greeting = "Bonjour <strong>{$clientName}</strong>,";
            $body = "
                <p>Votre contrat <strong>{$refContrat}</strong> d'un montant de <strong>{$montant}</strong>
                avec l'artisan <strong>{$artisanName}</strong> a été <strong style='color:#dc2626;'>expiré automatiquement</strong>
                car aucun paiement n'a été reçu dans le délai de <strong>48 heures</strong> suivant la signature.</p>
                <p>Si vous souhaitez toujours réaliser cette mission, nous vous invitons à contacter à nouveau l'artisan
                depuis votre tableau de bord pour créer un nouvel accord.</p>
                <p>La période de paiement de 48h est une mesure de protection pour les deux parties.</p>
            ";
        } else {
            $greeting = "Bonjour <strong>{$artisanName}</strong>,";
            $body = "
                <p>Le contrat <strong>{$refContrat}</strong> d'un montant de <strong>{$montant}</strong>
                avec le client <strong>{$clientName}</strong> a été <strong style='color:#dc2626;'>expiré automatiquement</strong>
                car le paiement n'a pas été effectué dans le délai imparti de <strong>48 heures</strong>.</p>
                <p>Aucune action de votre part n'est requise. Votre profil reste disponible pour d'autres clients.</p>
                <p>Si le client souhaite relancer la mission, il devra vous contacter à nouveau et signer un nouveau contrat.</p>
            ";
        }

        return "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto;'>
                <div style='background: #1e293b; padding: 24px; border-radius: 8px 8px 0 0;'>
                    <h1 style='color: #f97316; margin: 0; font-size: 22px;'>⏰ ArtisanConnect — Contrat Expiré</h1>
                </div>
                <div style='background: #f8fafc; padding: 24px; border-radius: 0 0 8px 8px; border: 1px solid #e2e8f0;'>
                    <p>{$greeting}</p>
                    {$body}
                    <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;'>
                    <p style='font-size: 13px; color: #64748b;'>
                        Référence contrat : <strong>{$refContrat}</strong><br>
                        Montant : <strong>{$montant}</strong>
                    </p>
                    <p style='margin-top: 20px;'>Cordialement,<br><strong>L'équipe ArtisanConnect</strong></p>
                    <p style='font-size: 11px; color: #94a3b8;'>Cet email est automatique. Merci de ne pas y répondre directement.</p>
                </div>
            </div>
        ";
    }
}
