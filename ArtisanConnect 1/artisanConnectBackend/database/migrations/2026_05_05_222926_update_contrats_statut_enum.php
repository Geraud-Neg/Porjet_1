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
        Schema::table('contrats', function (Blueprint $table) {
            // Utilisation d'une requête SQL brute car change() sur enum est complexe en Laravel selon la version de DB
            $table->enum('statut', [
                'pending', 'active', 'refused', 'counter_proposed', 'expired', 
                'paye', 'pending_validation', 'termine', 'litige'
            ])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contrats', function (Blueprint $table) {
            $table->enum('statut', ['pending', 'active', 'refused', 'counter_proposed', 'expired'])->default('pending')->change();
        });
    }
};
