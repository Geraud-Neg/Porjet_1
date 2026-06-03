<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Contrat;

class ContractValidatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contrat;
    public $pdfContent;
    public $role;

    /**
     * @param Contrat $contrat
     * @param string $pdfContent Le PDF généré en binaire
     * @param string $role 'client' ou 'artisan' (pour personnaliser le message)
     */
    public function __construct(Contrat $contrat, $pdfContent, $role = 'client')
    {
        $this->contrat = $contrat;
        $this->pdfContent = $pdfContent;
        $this->role = $role;
    }

    public function build()
    {
        $fileName = 'Facture_ArtisanConnect_' . $this->contrat->id . '.pdf';
        $subject = 'Travaux Validés - Votre facture ArtisanConnect (Réf: INV-' . str_pad($this->contrat->id, 6, '0', STR_PAD_LEFT) . ')';

        return $this->subject($subject)
                    ->html($this->renderHtml())
                    ->attachData($this->pdfContent, $fileName, [
                        'mime' => 'application/pdf',
                    ]);
    }

    private function renderHtml()
    {
        $clientName = $this->contrat->reservation->clientUser->name ?? 'Client';
        $artisanName = $this->contrat->reservation->artisanUser->name ?? 'Artisan';
        $montant = number_format($this->contrat->montant, 0, ',', ' ') . ' FCFA';

        return "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <h2 style='color: #4F46E5;'>Félicitations ! Votre mission est terminée.</h2>
                <p>Bonjour <strong>{$clientName}</strong>,</p>
                <p>Vous avez validé la fin des travaux pour votre mission avec <strong>{$artisanName}</strong>. En conséquence, les fonds ont été libérés pour l'artisan.</p>
                <p>Veuillez trouver ci-joint votre <strong>facture finale</strong> acquittée pour un montant de <strong>{$montant}</strong>.</p>
                <p>Votre prestation bénéficie désormais d'une <strong>garantie de 48 heures</strong>. En cas de problème lié à ces travaux, vous pouvez ouvrir un litige depuis votre tableau de bord.</p>
                <p style='margin-top: 20px;'>Merci d'avoir choisi ArtisanConnect,<br>L'équipe</p>
            </div>
        ";
    }
}
