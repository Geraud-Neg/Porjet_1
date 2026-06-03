<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class KycAdminMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $artisan;
    public $documentType;

    public function __construct(User $artisan, string $documentType)
    {
        $this->artisan = $artisan;
        $this->documentType = $documentType;
    }

    public function build()
    {
        return $this->subject("Nouveau document KYC soumis : {$this->artisan->name}")
                    ->view('emails.kyc_admin');
    }
}
