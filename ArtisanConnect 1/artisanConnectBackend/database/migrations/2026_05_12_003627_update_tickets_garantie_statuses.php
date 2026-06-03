<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE tickets_garantie MODIFY COLUMN statut ENUM('actif', 'expire', 'litige_ouvert', 'resolu', 'rembourse', 'attente_reponse_artisan', 'artisan_suspendu') DEFAULT 'actif'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tickets_garantie MODIFY COLUMN statut ENUM('actif', 'expire', 'litige_ouvert', 'resolu', 'rembourse') DEFAULT 'actif'");
    }
};
