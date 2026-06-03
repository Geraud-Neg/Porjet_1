<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Contrat;

class ContractSignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contrat;
    public $pdfData;

    /**
     * Create a new message instance.
     */
    public function __construct(Contrat $contrat, $pdfData)
    {
        $this->contrat = $contrat;
        $this->pdfData = $pdfData;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre contrat ArtisanConnect est prêt ! (#' . str_pad($this->contrat->id, 6, '0', STR_PAD_LEFT) . ')',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.contract-signed',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfData, 'Contrat_ArtisanConnect_' . $this->contrat->id . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
