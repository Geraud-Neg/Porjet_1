<?php

namespace App\Services\Sms;

use Twilio\Rest\Client;
use Illuminate\Support\Facades\Log;

class TwilioSmsProvider implements SmsProviderInterface
{
    private Client $client;
    private string $from;
    private bool $isTest;

    public function __construct()
    {
        $sid = config('services.twilio.account_sid');
        $token = config('services.twilio.auth_token');
        $this->from = config('services.twilio.phone_number');
        $this->isTest = config('services.twilio.environment') === 'test';

        if (!$this->isTest && (!$sid || !$token || !$this->from)) {
            throw new \RuntimeException('Configuration Twilio incomplete.');
        }

        $this->client = new Client($sid ?: 'test_sid', $token ?: 'test_token');
    }

    public function sendOTP(string $phone, string $code): bool
    {
        // Nettoyer le numéro
        $phone = $this->normalizePhone($phone);

        $message = "ArtisanConnect: Votre code de verification est: $code. Valable 10 minutes.";

        try {
            if ($this->isTest) {
                // Mode test Twilio : on logge au lieu d'envoyer
                Log::info("[TWILIO TEST] SMS envoyé à {$phone}: {$message}");
                return true;
            }

            $this->client->messages->create($phone, [
                'from' => $this->from,
                'body' => $message
            ]);

            Log::info("SMS OTP envoyé avec succès à {$phone}");
            return true;

        } catch (\Exception $e) {
            Log::error("Erreur Twilio SMS: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Normalise le numéro de téléphone au format international
     */
    private function normalizePhone(string $phone): string
    {
        // Supprime tout sauf les chiffres et le +
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // Si le numéro commence par 229 (indicatif Bénin) sans +
        if (str_starts_with($phone, '229') && !str_starts_with($phone, '+')) {
            $phone = '+' . $phone;
        }

        // Si le numéro commence par 0 (format local), ajouter +229
        if (str_starts_with($phone, '0')) {
            $phone = '+229' . substr($phone, 1);
        }

        return $phone;
    }
}
