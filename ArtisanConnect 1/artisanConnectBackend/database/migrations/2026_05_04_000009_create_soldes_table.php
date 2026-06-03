<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soldes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('contexte', ['client', 'artisan']);
            $table->decimal('solde_disponible', 12, 2)->default(0);
            $table->decimal('solde_bloque', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'contexte']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soldes');
    }
};
