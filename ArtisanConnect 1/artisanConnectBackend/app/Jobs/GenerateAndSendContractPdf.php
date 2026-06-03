<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Models\Contrat;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class GenerateAndSendContractPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $contrat;

    /**
     * Create a new job instance.
     */
    public function __construct(Contrat $contrat)
    {
        $this->contrat = $contrat;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $reservation = $this->contrat->reservation;
            $client = $reservation->clientUser;
            $artisan = $reservation->artisanUser;
            $artisanProfile = \App\Models\Artisan::where('user_id', $artisan->id)->first();

            // Génération du PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.contract', [
                'contrat' => $this->contrat,
                'client' => $client,
                'artisan' => $artisan,
                'artisanProfile' => $artisanProfile
            ]);
            $pdfData = $pdf->output();

            // Envoi de l'e-mail
            Mail::to($client->email)
                ->cc($artisan->email)
                ->send(new \App\Mail\ContractSignedMail($this->contrat, $pdfData));

            Log::info("Job GenerateAndSendContractPdf terminé pour le contrat #" . $this->contrat->id);
        } catch (\Exception $e) {
            Log::error("Erreur dans GenerateAndSendContractPdf pour le contrat #" . $this->contrat->id . " : " . $e->getMessage());
        }
    }
}
