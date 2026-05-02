<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class UpdateTwilioWebhook extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'twilio:update-webhook';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Met à jour l\'URL du Webhook Twilio avec l\'adresse publique Ngrok actuelle';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Récupération de l\'URL Ngrok...');

        try {
            // 1. Récupérer les tunnels actifs depuis l'API locale de Ngrok
            $response = \Illuminate\Support\Facades\Http::get('http://127.0.0.1:4040/api/tunnels');

            if (!$response->successful()) {
                $this->error('Impossible de contacter l\'API Ngrok. Est-il lancé ?');
                return 1;
            }

            $tunnels = $response->json()['tunnels'] ?? [];
            $publicUrl = null;

            foreach ($tunnels as $tunnel) {
                if ($tunnel['proto'] === 'https') {
                    $publicUrl = $tunnel['public_url'];
                    break;
                }
            }

            if (!$publicUrl) {
                $this->error('Aucun tunnel HTTPS trouvé dans Ngrok.');
                return 1;
            }

            $webhookUrl = $publicUrl . '/api/whatsapp/reply';
            $this->info("URL Ngrok trouvée : {$publicUrl}");
            $this->info("URL du Webhook à configurer : {$webhookUrl}");

            // 2. Préparer les identifiants Twilio
            $sid = env('TWILIO_SID');
            $token = env('TWILIO_TOKEN');
            $serviceSid = env('TWILIO_MESSAGING_SERVICE_SID');

            if (!$sid || !$token) {
                $this->error('TWILIO_SID ou TWILIO_TOKEN manquant dans le fichier .env');
                return 1;
            }

            // 3. Essayer la mise à jour automatique via Messaging Service si présent
            if ($serviceSid) {
                $this->info("Tentative de mise à jour automatique via Messaging Service ({$serviceSid})...");
                
                $twilioUrl = "https://messaging.twilio.com/v1/Services/{$serviceSid}";

                $twilioResponse = \Illuminate\Support\Facades\Http::withBasicAuth($sid, $token)
                    ->asForm()
                    ->post($twilioUrl, [
                        'InboundRequestUrl' => $webhookUrl,
                        'InboundMethod' => 'POST',
                    ]);

                if ($twilioResponse->successful()) {
                    $this->info('✅ Webhook mis à jour avec succès via Messaging Service !');
                    return 0;
                } else {
                    $this->warn('⚠️ Échec de la mise à jour via Messaging Service : ' . $twilioResponse->body());
                    $this->line("Passage en mode manuel...");
                }
            } else {
                $this->info("💡 Conseil : Ajoutez TWILIO_MESSAGING_SERVICE_SID dans votre .env pour automatiser cette étape à 100%.");
            }

            // 4. Mode Manuel / Fallback : Afficher l'URL et le lien
            $this->newLine();
            $this->info("--- CONFIGURATION MANUELLE ---");
            $this->line("1. Copiez cette URL : " . $webhookUrl);
            $this->line("2. Allez ici : https://console.twilio.com/us1/develop/sms/settings/whatsapp-sandbox");
            $this->line("3. Collez l'URL dans 'When a message comes in' et sauvegardez.");
            $this->info("------------------------------");

            return 0;

        } catch (\Exception $e) {
            $this->error('Une erreur est survenue : ' . $e->getMessage());
            return 1;
        }
    }
}
