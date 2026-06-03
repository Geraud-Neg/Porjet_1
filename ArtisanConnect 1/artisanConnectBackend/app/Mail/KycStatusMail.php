<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class KycStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $status;
    public $motif;

    public function __construct(User $user, string $status, ?string $motif = null)
    {
        $this->user = $user;
        $this->status = $status;
        $this->motif = $motif;
    }

    public function build()
    {
        $subject = $this->status === 'valide' 
            ? '✅ Félicitations, votre identité est confirmée !' 
            : '⚠️ Action requise : Mise à jour de vos documents KYC';

        return $this->subject($subject)
                    ->view('emails.kyc_status');
    }
}
