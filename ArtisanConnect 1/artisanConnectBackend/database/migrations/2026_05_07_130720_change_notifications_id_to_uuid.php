<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Corriger l'ID pour accepter les UUID et le définir comme clé primaire
            $table->uuid('id')->primary()->change();

            // Rendre user_id nullable pour éviter l'erreur "Field 'user_id' doesn't have a default value"
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Revenir en BIGINT auto-incrémenté si besoin
            $table->bigIncrements('id')->change();

            // Revenir à user_id obligatoire
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
