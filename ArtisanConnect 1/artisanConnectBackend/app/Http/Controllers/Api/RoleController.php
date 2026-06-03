<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\Client;
use App\Models\Solde;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user()->load(['client', 'artisan', 'admin', 'soldes']);

        return response()->json([
            'success' => true,
            'roles' => $user->getRoles(),
            'active_role' => $this->resolveActiveRole($request),
            'user' => $user,
        ]);
    }

    public function switch(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|in:client,artisan,admin',
        ]);

        $user = $request->user();
        $roles = $user->getRoles();

        if (!in_array($data['role'], $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Ce profil n\'est pas encore actif sur votre compte.',
                'roles' => $roles,
            ], 403);
        }

        return response()->json([
            'success' => true,
            'active_role' => $data['role'],
            'dashboard_url' => $this->dashboardUrl($data['role']),
            'roles' => $roles,
        ]);
    }

    public function enableClient(Request $request)
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            Client::firstOrCreate(['user_id' => $user->id]);
            Solde::firstOrCreate(
                ['user_id' => $user->id, 'contexte' => 'client'],
                ['solde_disponible' => 0, 'solde_bloque' => 0]
            );
        });

        return $this->enabledRoleResponse($request, 'client');
    }

    public function enableArtisan(Request $request)
    {
        $data = $request->validate([
            'metier' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'ville' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            Artisan::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'metier' => $data['metier'] ?? 'Non renseigne',
                    'bio' => $data['bio'] ?? null,
                    'ville' => $data['ville'] ?? $user->ville,
                    'latitude' => $data['latitude'] ?? $user->latitude,
                    'longitude' => $data['longitude'] ?? $user->longitude,
                ]
            );

            Solde::firstOrCreate(
                ['user_id' => $user->id, 'contexte' => 'artisan'],
                ['solde_disponible' => 0, 'solde_bloque' => 0]
            );
        });

        return $this->enabledRoleResponse($request, 'artisan');
    }

    private function enabledRoleResponse(Request $request, string $role)
    {
        $user = $request->user()->fresh()->load(['client', 'artisan', 'admin', 'soldes']);

        return response()->json([
            'success' => true,
            'message' => 'Profil ' . $role . ' active avec succes.',
            'active_role' => $role,
            'dashboard_url' => $this->dashboardUrl($role),
            'roles' => $user->getRoles(),
            'user' => $user,
        ]);
    }

    private function resolveActiveRole(Request $request): string
    {
        $requestedRole = $request->query('role') ?: $request->input('role');
        $roles = $request->user()->getRoles();

        if ($requestedRole && in_array($requestedRole, $roles, true)) {
            return $requestedRole;
        }

        return in_array('client', $roles, true) ? 'client' : ($roles[0] ?? 'client');
    }

    private function dashboardUrl(string $role): string
    {
        return match ($role) {
            'admin' => 'admin-kyc.html',
            'artisan' => 'dashboard-artisan.html',
            default => 'dashboard-client.html',
        };
    }
}
