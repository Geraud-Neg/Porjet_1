<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkValidationReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contrat;

    public function __construct($contrat)
    {
        $this->contrat = $contrat;
    }

    public function build()
    {
        return $this
            ->subject("Rappel de validation - Contrat #{$this->contrat->id}")
            ->view('emails.work_validation_reminder', [
                'contrat' => $this->contrat,
                'clientName' => $this->contrat->reservation->clientUser->name ?? 'Client',
                'artisanName' => $this->contrat->reservation->artisanUser->name ?? 'Artisan',
                'service' => $this->contrat->reservation->problem_description,
            ]);
    }
}
