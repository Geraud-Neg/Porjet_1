<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contrat;
    public $destinataireType; // 'client' or 'artisan'

    public function __construct($contrat, $destinataireType)
    {
        $this->contrat = $contrat;
        $this->destinataireType = $destinataireType;
    }

    public function build()
    {
        $subject = $this->destinataireType === 'client' 
            ? "Paiement sécurisé - Votre réservation est confirmée" 
            : "Bonne nouvelle ! Le paiement pour votre mission a été sécurisé";

        $mail = $this->subject($subject)
                     ->html($this->renderHtml());

        // Si c'est le client, on lui envoie son reçu de paiement (Escrow)
        if ($this->destinataireType === 'client') {
            try {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.receipt', [
                    'contrat' => $this->contrat,
                    'client' => $this->contrat->reservation->clientUser,
                    'artisan' => $this->contrat->reservation->artisanUser
                ]);
                
                $mail->attachData($pdf->output(), 'Recu_Paiement_ArtisanConnect.pdf', [
                    'mime' => 'application/pdf',
                ]);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Erreur génération reçu PDF: " . $e->getMessage());
            }
        }

        return $mail;
    }

    private function renderHtml()
    {
        $clientName = $this->contrat->reservation->clientUser->name ?? 'Client';
        $artisanName = $this->contrat->reservation->artisanUser->name ?? 'Artisan';
        $montant = number_format($this->contrat->montant, 0, ',', ' ') . ' FCFA';
        $service = $this->contrat->reservation->problem_description;

        if ($this->destinataireType === 'client') {
            return "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <h2 style='color: #2563eb;'>Paiement Sécurisé !</h2>
                    <p>Bonjour <strong>{$clientName}</strong>,</p>
                    <p>Votre paiement de <strong>{$montant}</strong> pour le service <em>'{$service}'</em> avec <strong>{$artisanName}</strong> a été reçu et sécurisé par ArtisanConnect (système d'Escrow).</p>
                    <p>L'artisan a été notifié et peut maintenant démarrer les travaux. Les fonds ne lui seront versés qu'après votre validation finale une fois le travail terminé.</p>
                    <p style='margin-top: 20px;'>Merci de votre confiance,<br>L'équipe ArtisanConnect</p>
                </div>
            ";
        } else {
            return "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <h2 style='color: #10b981;'>Bonne nouvelle !</h2>
                    <p>Bonjour <strong>{$artisanName}</strong>,</p>
                    <p>Le client <strong>{$clientName}</strong> vient de sécuriser le paiement de <strong>{$montant}</strong> pour votre mission : <em>'{$service}'</em>.</p>
                    <p><strong>Vous pouvez maintenant démarrer les travaux en toute sérénité !</strong></p>
                    <p>Une fois les travaux terminés, marquez la mission comme 'Terminée' dans votre dashboard pour que le client puisse débloquer les fonds.</p>
                    <p style='margin-top: 20px;'>Bon travail,<br>L'équipe ArtisanConnect</p>
                </div>
            ";
        }
    }
}
