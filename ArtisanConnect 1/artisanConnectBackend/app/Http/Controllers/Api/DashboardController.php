<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Contrat;
use App\Models\Reservation;
use App\Models\Solde;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $user = $request->user();

        $role = $request->query('role') ?: $request->input('role');

        if ($role === 'client') {
            if (!$user->isClient()) {
                return response()->json(['success' => false, 'message' => 'Profil client requis.'], 403);
            }

            return $this->clientStats($user);
        }

        if ($role === 'artisan') {
            if (!$user->isArtisan()) {
                return response()->json(['success' => false, 'message' => 'Profil artisan requis.'], 403);
            }

            return $this->artisanStats($user);
        }

        if ($user->isArtisan()) {
            return $this->artisanStats($user);
        }

        return $this->clientStats($user);
    }

    private function artisanStats($user)
    {
        $solde = Solde::where('user_id', $user->id)->where('contexte', 'artisan')->first();
        
        $stats = [
            'disponible' => $solde ? $solde->solde_disponible : 0,
            'bloque' => $solde ? $solde->solde_bloque : 0,
            'total_contrats' => Contrat::whereHas('reservation', function($q) use ($user) { $q->where('artisan_id', $user->id); })->count(),
            'contrats_actifs' => Contrat::whereHas('reservation', function($q) use ($user) { $q->where('artisan_id', $user->id); })->whereIn('statut', ['active', 'paye'])->count(),
            'reservations_en_attente' => Reservation::where('artisan_id', $user->id)->where('status', 'en_attente_artisan')->count(),
            'activites_recentes' => Contrat::with('reservation.clientUser')
                                    ->whereHas('reservation', function($q) use ($user) { $q->where('artisan_id', $user->id); })
                                    ->latest()
                                    ->take(5)
                                    ->get()
        ];

        return response()->json($stats);
    }

    private function clientStats($user)
    {
        $stats = [
            'total_depense' => Contrat::where('client_id', $user->id)->whereIn('statut', ['paye', 'termine'])->sum('montant'),
            'total_reservations' => Reservation::where('client_id', $user->id)->count(),
            'contrats_en_cours' => Contrat::where('client_id', $user->id)->whereIn('statut', ['valide', 'paye'])->count(),
            'activites_recentes' => Contrat::with('artisanUser')
                                    ->where('client_id', $user->id)
                                    ->latest()
                                    ->take(5)
                                    ->get()
        ];

        return response()->json($stats);
    }
}
