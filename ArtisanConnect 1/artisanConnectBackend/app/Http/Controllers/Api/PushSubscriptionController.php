<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Auth;

class PushSubscriptionController extends Controller
{
    /**
     * Enregistrer ou mettre à jour un abonnement push
     */
    public function subscribe(Request $request)
    {
        $request->validate([
            'endpoint' => 'required|url',
            'keys.p256dh' => 'required',
            'keys.auth' => 'required'
        ]);

        $subscription = PushSubscription::updateOrCreate(
            ['endpoint' => $request->endpoint],
            [
                'user_id' => Auth::id(),
                'key_p256dh' => $request->keys['p256dh'],
                'key_auth' => $request->keys['auth']
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Abonnement enregistré avec succès.'
        ]);
    }

    /**
     * Supprimer un abonnement push
     */
    public function unsubscribe(Request $request)
    {
        $request->validate([
            'endpoint' => 'required|url'
        ]);

        PushSubscription::where('endpoint', $request->endpoint)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Abonnement supprimé.'
        ]);
    }
}
