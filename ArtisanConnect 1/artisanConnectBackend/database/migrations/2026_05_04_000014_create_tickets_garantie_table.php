<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets_garantie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->onDelete('cascade');
            $table->foreignId('paiement_id')->constrained()->onDelete('cascade');
            $table->enum('statut', [
                'actif',           // Garantie en cours (7 jours)
                'expire',          // Expiré sans action
                'litige_ouvert',   // Client a signalé un problème
                'resolu',          // Artisan a résolu
                'rembourse'        // Admin a remboursé
            ])->default('actif');
            $table->timestamp('date_expiration');
            $table->text('motif_litige')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('resolu_par')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets_garantie');
    }
};
