<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // On crée l'administrateur
        User::create([
            'id' => 3,
            'name' => 'Administrateur',
            'email' => 'admin@artisan.com',
            'password' => 'admin',
            'whatsapp_number' => '+22900000001',
            'account_type' => 'admin'
        ]);

        // On crée l'artisan Marc Dubois
        User::create([
            'id' => 2,
            'name' => 'Marc Dubois',
            'email' => 'marc.dubois@exemple.com',
            'password' => 'password123',
            'whatsapp_number' => '+22997527112', 
            'account_type' => 'artisan',
            'job' => 'Plombier Expert',
            'location' => 'Cotonou, Bénin',
            'about' => 'Plus de 10 ans d\'expérience dans le dépannage d\'urgence.'
        ]);

        // On peut aussi créer un client par défaut
        User::create([
            'id' => 1,
            'name' => 'Client Test',
            'email' => 'client@exemple.com',
            'password' => 'password123',
            'whatsapp_number' => '+22900000000',
            'account_type' => 'client'
        ]);
    }
}
