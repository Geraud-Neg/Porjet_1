<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('artisan_id')->constrained('users')->onDelete('cascade');
            $table->text('description')->nullable();
            $table->enum('statut', [
                'en_attente',    // Demande initiale
                'confirmee',     // Contrat accepté, marché conclu
                'en_cours',      // Prestation démarrée
                'terminee',      // Prestation terminée par l'artisan
                'validee',       // Client a validé
                'annulee',       // Annulée
                'litige'         // Litige ouvert
            ])->default('en_attente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
