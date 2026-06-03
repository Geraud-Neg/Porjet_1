<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contrat;
    public $type; // 'proposal', 'started', 'finished', 'validated'
    public $destinataireType; // 'client' or 'artisan'
    public $clearCode;

    public function __construct($contrat, $type, $destinataireType, $clearCode = null)
    {
        $this->contrat = $contrat;
        $this->type = $type;
        $this->destinataireType = $destinataireType;
        $this->clearCode = $clearCode;
    }

    public function build()
    {
        $subject = $this->getSubject();

        if ($this->type === 'finished' && $this->destinataireType === 'client') {
            return $this->subject($subject)->view('emails.work_finished_pin', [
                'contrat' => $this->contrat,
                'clientName' => $this->contrat->reservation->clientUser->name ?? 'Client',
                'artisanName' => $this->contrat->reservation->artisanUser->name ?? 'Artisan',
                'service' => $this->contrat->reservation->problem_description,
                'code' => $this->clearCode ?? $this->contrat->validation_code,
            ]);
        }

        return $this->subject($subject)->html($this->renderHtml());
    }

    private function getSubject()
    {
        switch ($this->type) {
            case 'proposal': return "Nouveau devis reçu - ArtisanConnect";
            case 'started': return "Travaux démarrés ! - ArtisanConnect";
            case 'finished': return "🔑 Code de validation de fin de travaux - ArtisanConnect";
            case 'validated': return "Félicitations ! Mission terminée et payée - ArtisanConnect";
            default: return "Mise à jour de votre mission - ArtisanConnect";
        }
    }

    private function renderHtml()
    {
        $clientName = $this->contrat->reservation->clientUser->name ?? 'Client';
        $artisanName = $this->contrat->reservation->artisanUser->name ?? 'Artisan';
        $montant = number_format($this->contrat->montant, 0, ',', ' ') . ' FCFA';
        $service = $this->contrat->reservation->problem_description;
        $code = $this->clearCode ?? $this->contrat->validation_code;

        if ($this->type === 'proposal') {
            return "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <h2 style='color: #2563eb;'>Nouveau devis reçu</h2>
                    <p>Bonjour <strong>{$clientName}</strong>,</p>
                    <p>L'artisan <strong>{$artisanName}</strong> vient de vous envoyer un devis de <strong>{$montant}</strong> pour votre demande : <em>'{$service}'</em>.</p>
                    <p>Vous pouvez consulter les détails et accepter le devis directement depuis votre messagerie sur ArtisanConnect.</p>
                    <p style='margin-top: 20px;'>L'équipe ArtisanConnect</p>
                </div>
            ";
        }

        if ($this->type === 'started') {
            return "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <h2 style='color: #10b981;'>C'est parti !</h2>
                    <p>Bonjour <strong>{$clientName}</strong>,</p>
                    <p>L'artisan <strong>{$artisanName}</strong> a officiellement démarré les travaux pour : <em>'{$service}'</em>.</p>
                    <p>Nous vous tiendrons informé dès que les travaux seront terminés.</p>
                    <p style='margin-top: 20px;'>L'équipe ArtisanConnect</p>
                </div>
            ";
        }

        if ($this->type === 'validated') {
            return "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <h2 style='color: #10b981;'>Mission Terminée !</h2>
                    <p>Bonjour <strong>{$artisanName}</strong>,</p>
                    <p>Le client <strong>{$clientName}</strong> a validé les travaux pour : <em>'{$service}'</em>.</p>
                    <p><strong>Les fonds ont été libérés et ajoutés à votre solde disponible.</strong></p>
                    <p>Merci pour votre professionnalisme !</p>
                    <p style='margin-top: 20px;'>L'équipe ArtisanConnect</p>
                </div>
            ";
        }

        return "<p>Mise à jour de votre contrat {$this->contrat->id}.</p>";
    }
}
