<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('metier');
            $table->text('bio')->nullable();
            $table->unsignedTinyInteger('badge_level')->default(0); // 0=non vérifié, 1=Agréé, 2=Confirmé
            $table->enum('statut_disponibilite', ['disponible', 'indisponible'])->default('disponible');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artisans');
    }
};
