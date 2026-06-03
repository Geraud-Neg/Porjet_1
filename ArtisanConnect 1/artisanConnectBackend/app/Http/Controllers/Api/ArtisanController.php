<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ArtisanController extends Controller
{
    public function index(Request $request)
    {
        $query = \App\Models\Artisan::with(['user', 'services'])
            ->where('kyc_status', 'verified')
            ->where('statut_disponibilite', 'disponible')
            ->where('badge_level', '>', 0);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('metier', 'like', "%$q%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%$q%");
                    });
            });
        }

        $metier = $request->category ?: $request->metier;
        if (!empty($metier)) {
            $query->where('metier', 'like', "%$metier%");
        }

        if ($request->filled('ville')) {
            $ville = $request->ville;
            $query->whereHas('user', function ($u) use ($ville) {
                $u->where('ville', 'like', "%$ville%");
            });
        }

        if ($request->filled('quartier')) {
            $quartier = $request->quartier;
            $query->whereHas('user', function ($u) use ($quartier) {
                $u->where('quartier', 'like', "%$quartier%");
            });
        }

        $useGeolocation = $request->lat && $request->lng;
        $radius = $request->filled('radius') ? (float) $request->radius : null;
        $perPage = min((int) $request->input('per_page', 20), 50);
        $page = (int) $request->input('page', 1);

        if ($useGeolocation) {
            $userLat = (float) $request->lat;
            $userLng = (float) $request->lng;
            $distanceSelect = "(6371 * acos(cos(radians($userLat)) * cos(radians(users.latitude)) * cos(radians(users.longitude) - radians($userLng)) + sin(radians($userLat)) * sin(radians(users.latitude))))";

            $query->join('users', 'artisans.user_id', '=', 'users.id')
                ->selectRaw("artisans.*, {$distanceSelect} AS distance")
                ->whereNotNull('users.latitude')
                ->whereNotNull('users.longitude')
                ->orderBy('distance');

            $artisans = $query->simplePaginate($perPage, ['*'], 'page', $page);

            if ($radius) {
                $filtered = collect($artisans->items())->filter(fn($a) => ($a->distance ?? 9999) <= $radius);
                $artisans->setCollection($filtered);
            }
        } else {
            $query->latest();
            $artisans = $query->paginate($perPage, ['*'], 'page', $page);
        }

        if ($request->filled('min_rating')) {
            $filtered = collect($artisans->items())->filter(function ($artisan) use ($request) {
                return $artisan->noteMoyenne() >= (float) $request->min_rating;
            })->values();
            $artisans->setCollection($filtered);
        }

        $badgeNames = [0 => 'Non verifie', 1 => 'Bronze', 2 => 'Argent', 3 => 'Or'];
        $formattedArtisans = collect($artisans->items())->map(fn($artisan) => $this->formatArtisan($artisan, $badgeNames));

        return response()->json([
            'success' => true,
            'data' => $formattedArtisans,
            'pagination' => [
                'current_page' => $artisans->currentPage(),
                'last_page' => method_exists($artisans, 'lastPage') ? $artisans->lastPage() : ($artisans->hasMorePages() ? $artisans->currentPage() + 1 : $artisans->currentPage()),
                'per_page' => $artisans->perPage(),
                'total' => method_exists($artisans, 'total') ? $artisans->total() : count($artisans->items()),
                'has_more' => $artisans->hasMorePages(),
            ],
        ]);
    }

    public function show($id)
    {
        $badgeNames = [0 => 'Non verifie', 1 => 'Bronze', 2 => 'Argent', 3 => 'Or'];

        $artisan = \App\Models\Artisan::with(['user', 'services'])
            ->where('user_id', $id)
            ->where('kyc_status', 'verified')
            ->where('statut_disponibilite', 'disponible')
            ->where('badge_level', '>', 0)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $this->formatArtisan($artisan, $badgeNames),
        ]);
    }

    private function formatArtisan($artisan, array $badgeNames): array
    {
        $user = $artisan->user;
        $reviewsCount = \App\Models\Avis::whereHas('reservation', fn($q) => $q->where('artisan_id', $user->id))->count();
        $portfolio = \App\Models\Media::where('user_id', $user->id)
            ->where('type', 'portfolio')
            ->latest()
            ->get()
            ->map(fn($media) => [
                'title' => $media->titre,
                'url' => $media->url,
                'type' => 'portfolio',
            ])
            ->values();
        $services = $artisan->services->map(fn($service) => [
            'name' => $service->name,
            'price' => $service->price_min,
            'description' => $service->description,
        ])->values();
        $diplomes = $artisan->diplomes ? json_decode($artisan->diplomes, true) : [];
        $firstService = $artisan->services->first();
        $firstPrice = $firstService ? (float) $firstService->price_min : 0;
        $responseStats = $this->calculateResponseStats($user->id);

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'job' => $artisan->metier ?? 'Artisan qualifie',
            'avatar' => $user->avatar ? $user->avatar : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=random',
            'location' => $user->ville ?? 'Benin',
            'latitude' => $user->latitude ? (float) $user->latitude : null,
            'longitude' => $user->longitude ? (float) $user->longitude : null,
            'distance' => isset($artisan->distance) ? round($artisan->distance, 1) : null,
            'price' => $firstPrice,
            'priceText' => $firstPrice > 0 ? number_format($firstPrice, 0, ',', ' ') . ' FCFA' : 'Sur Devis',
            'rating' => $artisan->noteMoyenne(),
            'reviews' => $reviewsCount,
            'reviews_count' => $reviewsCount,
            'about' => $artisan->bio ?? 'Aucune description disponible.',
            'category' => $artisan->metier ?? 'Autre',
            'badge_level' => $artisan->badge_level,
            'badge_name' => $badgeNames[$artisan->badge_level] ?? 'Non verifie',
            'tag' => $artisan->badge_level > 0 ? ($badgeNames[$artisan->badge_level] ?? 'Verifie') : 'Nouveau',
            'verified' => $artisan->badge_level > 0,
            'is_available' => $artisan->statut_disponibilite === 'disponible',
            'services' => $services,
            'portfolio' => $portfolio,
            'diplomes' => is_array($diplomes) ? $diplomes : [],
            'diploma_title' => is_array($diplomes) && isset($diplomes[0]['title']) ? $diplomes[0]['title'] : null,
            'member_since' => optional($user->created_at)->format('Y'),
            'missions_completed_count' => \App\Models\Reservation::where('artisan_id', $user->id)->where('statut', 'terminee')->count(),
            'response_rate' => $responseStats['response_rate'],
            'response_time' => $responseStats['response_time'],
            'seed' => 'art_' . $artisan->id,
        ];
    }

    private function calculateResponseStats(int $artisanUserId): array
    {
        $reservations = \App\Models\Reservation::with(['messages' => function ($query) {
                $query->where('contenu', 'not like', '[SYSTEM]%')
                    ->orderBy('created_at');
            }])
            ->where('artisan_id', $artisanUserId)
            ->latest()
            ->limit(50)
            ->get();

        $eligibleConversations = 0;
        $answeredConversations = 0;
        $totalResponseMinutes = 0;

        foreach ($reservations as $reservation) {
            $firstClientMessage = $reservation->messages
                ->first(fn($message) => (int) $message->expediteur_id !== $artisanUserId);

            if (!$firstClientMessage) {
                continue;
            }

            $eligibleConversations++;

            $firstArtisanReply = $reservation->messages
                ->first(fn($message) => (int) $message->expediteur_id === $artisanUserId
                    && $message->created_at->greaterThan($firstClientMessage->created_at));

            if (!$firstArtisanReply) {
                continue;
            }

            $answeredConversations++;
            $totalResponseMinutes += $firstClientMessage->created_at->diffInMinutes($firstArtisanReply->created_at);
        }

        if ($eligibleConversations === 0) {
            return [
                'response_rate' => '--',
                'response_time' => '--',
            ];
        }

        $averageMinutes = $answeredConversations > 0
            ? (int) round($totalResponseMinutes / $answeredConversations)
            : null;

        return [
            'response_rate' => round(($answeredConversations / $eligibleConversations) * 100) . '%',
            'response_time' => $averageMinutes !== null ? $this->formatResponseTime($averageMinutes) : '--',
        ];
    }

    private function formatResponseTime(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes <= 1 ? '1 min' : $minutes . ' min';
        }

        if ($minutes < 1440) {
            $hours = (int) ceil($minutes / 60);
            return $hours . 'h';
        }

        $days = (int) ceil($minutes / 1440);
        return $days . 'j';
    }
}
