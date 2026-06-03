<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Media;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        // On charge l'artisan, les services associés et les soldes
        $user = $request->user()->load(['artisan', 'services', 'soldes']);

        // Gains des contrats terminés (paiements libérés)
        $earningsLibere = \App\Models\Paiement::where('artisan_id', $user->id)
            ->where('statut', 'libere')
            ->sum('montant_artisan');

        // Gains des déblocages partiels en cours (paiements encore bloqués)
        $earningsPartiels = \App\Models\Paiement::where('artisan_id', $user->id)
            ->where('statut', 'bloque')
            ->sum('montant_libere');

        $totalEarnings = (float) $earningsLibere + (float) $earningsPartiels;
        
        $userData = $user->toArray();
        $userData['roles'] = $user->getRoles();
        $userData['total_earnings'] = $totalEarnings;
        
        if ($user->artisan) {
            $userData['average_rating'] = $user->artisan->noteMoyenne();
            $userData['total_avis'] = \App\Models\Avis::where('artisan_id', $user->id)->count();
            // Force load the badge_level if needed
            $userData['badge_level'] = $user->artisan->badge_level;
        }
        
        return response()->json([
            'status' => 'success',
            'user' => $userData
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'job'      => 'sometimes|string|max:255',
            'about'    => 'sometimes|string',
            'location' => 'sometimes|string',
            'latitude' => 'sometimes|nullable|numeric',
            'longitude'=> 'sometimes|nullable|numeric',
            'statut_disponibilite' => 'sometimes|string|in:disponible,indisponible',
            'services' => 'sometimes|array',
            'diplomes' => 'sometimes|array',
            'portfolio' => 'sometimes|array',
            'portfolio.*' => 'file|mimes:jpg,jpeg,png,webp,mp4,mov,avi,pdf|max:10240',
        ]);

        if (isset($validated['name'])) $user->name = $validated['name'];
        if (isset($validated['location'])) $user->ville = $validated['location'];
        if (isset($validated['latitude'])) $user->latitude = $validated['latitude'];
        if (isset($validated['longitude'])) $user->longitude = $validated['longitude'];

        // Si l'utilisateur est un artisan, on met à jour ses infos spécifiques
        if ($user->artisan) {
            if (isset($validated['job'])) $user->artisan->metier = $validated['job'];
            if (isset($validated['about'])) $user->artisan->bio = $validated['about'];
            if (isset($validated['statut_disponibilite'])) {
                $user->artisan->statut_disponibilite = $validated['statut_disponibilite'];
            }
            // Sauvegarder les diplômes (tableau de titres en texte simple)
            if (isset($validated['diplomes'])) {
                $user->artisan->diplomes = json_encode($validated['diplomes']);
            }
            $user->artisan->save();
        }

        // Handle Avatar Upload
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = asset('storage/' . $path);
        }

        if ($request->hasFile('portfolio')) {
            foreach ($request->file('portfolio') as $file) {
                $path = $file->store('portfolio/artisan_' . $user->id, 'public');
                Media::create([
                    'user_id' => $user->id,
                    'type' => 'portfolio',
                    'url' => asset('storage/' . $path),
                    'titre' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                ]);
            }
        }

        $user->save();

        // Update Services (si artisan)
        if ($user->artisan && isset($validated['services'])) {
            $user->artisan->services()->delete(); // Clear old ones
            foreach ($validated['services'] as $service) {
                $user->artisan->services()->create([
                    'name' => $service['name'],
                    'price_min' => $this->normalizePrice($service['price'] ?? null),
                    'description' => $service['description'] ?? null
                ]);
            }
        }

        $user->load(['artisan', 'services']);
        $userData = $user->toArray();
        $userData['roles'] = $user->getRoles();

        $user->user_id = $user->id; // for notification targetId compat
        $user->notify(new \App\Notifications\GeneralNotification(
            "Mise à jour de profil",
            "Votre profil a été mis à jour avec succès.",
            $user->id,
            '/dashboard-edit-profile.html'
        ));

        return response()->json([
            'status' => 'success',
            'message' => 'Profil mis à jour avec succès',
            'user' => $userData
        ]);
    }

    private function normalizePrice($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^\d,\.]/', '', (string) $value);
        $cleaned = str_replace(',', '.', $cleaned);

        return is_numeric($cleaned) ? (float) $cleaned : null;
    }
}
