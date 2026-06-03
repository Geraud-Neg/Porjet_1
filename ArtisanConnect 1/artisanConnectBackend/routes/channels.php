<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('reservation.{id}', function ($user, $id) {
    $reservation = \App\Models\Reservation::find($id);
    if (!$reservation) {
        return false;
    }
    
    // Seulement les deux parties peuvent écouter. Un canal de présence doit retourner un tableau d'infos.
    if ((int) $user->id === (int) $reservation->client_id || (int) $user->id === (int) $reservation->artisan_id) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => ($user->id === $reservation->artisan_id ? 'artisan' : 'client')
        ];
    }
    return false;
});
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});