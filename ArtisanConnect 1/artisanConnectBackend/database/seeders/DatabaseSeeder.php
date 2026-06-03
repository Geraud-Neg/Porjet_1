<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Admin;
use App\Models\Client;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Compte Admin par défaut ──
        $admin = User::create([
            'name' => 'Administrateur',
            'email' => 'admin@artisanconnect.bj',
            'password' => 'admin2026',
            'phone' => '+22901000000',
            'ville' => 'Cotonou',
            'quartier' => 'Centre',
        ]);
        Admin::create(['user_id' => $admin->id]);

        // ── Soldes initiaux pour l'admin ──
        \App\Models\Solde::create(['user_id' => $admin->id, 'contexte' => 'admin']);
    }
}
