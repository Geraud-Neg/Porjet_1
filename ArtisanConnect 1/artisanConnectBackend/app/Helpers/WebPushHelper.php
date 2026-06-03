<?php

namespace App\Helpers;

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;
use App\Models\PushSubscription;

class WebPushHelper
{
    /**
     * Envoyer une notification push à un utilisateur spécifique
     */
    public static function send($userId, $title, $body, $url = '/')
    {
        $subscriptions = PushSubscription::where('user_id', $userId)->get();

        if ($subscriptions->isEmpty()) {
            return false;
        }

        $auth = [
            'VAPID' => [
                'subject' => config('services.push.subject', 'mailto:admin@artisanconnect.bj'),
                'publicKey' => config('services.push.public_key'),
                'privateKey' => config('services.push.private_key'),
            ],
        ];

        $webPush = new WebPush($auth);
        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url
        ]);

        foreach ($subscriptions as $sub) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->key_p256dh,
                    'authToken' => $sub->key_auth,
                ]),
                $payload
            );
        }

        foreach ($webPush->flush() as $report) {
            if (!$report->isSuccess()) {
                // Optionnel : Supprimer l'abonnement s'il est expiré (404/410)
                if (in_array($report->getResponse()->getStatusCode(), [404, 410])) {
                    PushSubscription::where('endpoint', $report->getEndpoint())->delete();
                }
            }
        }

        return true;
    }
}
