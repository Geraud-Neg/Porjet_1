<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class ArtisanController extends Controller
{
    /**
     * Liste tous les artisans
     */
    public function index()
    {
        $artisans = User::where('account_type', 'artisan')
            ->select('id', 'name', 'job', 'location', 'account_type', 'about', 'avatar')
            ->get();

        // On formate les données pour qu'elles correspondent au format attendu par le frontend
        $formattedArtisans = $artisans->map(function ($artisan) {
            return [
                'id' => (string) $artisan->id,
                'name' => $artisan->name,
                'job' => $artisan->job ?? 'Artisan Qualifié',
                'avatar' => $artisan->avatar ? $artisan->avatar : 'https://ui-avatars.com/api/?name=' . urlencode($artisan->name) . '&background=random',
                'location' => $artisan->location ?? 'Bénin',
                'price' => 0,
                'priceText' => 'Sur Devis',
                'rating' => 5.0, // Par défaut pour les nouveaux
                'reviews' => 0,
                'about' => $artisan->about ?? 'Aucune description disponible.',
                'category' => $artisan->job ?? 'Autre',
                'tag' => 'Nouveau',
                'verified' => false,
                'seed' => 'new_' . $artisan->id
            ];
        });

        return response()->json($formattedArtisans);
    }
}
