<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contrats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->onDelete('cascade');
            $table->text('scope_travaux');
            $table->decimal('montant', 12, 2);
            $table->unsignedInteger('delai_jours');
            $table->text('commentaire')->nullable();
            $table->enum('statut', ['pending', 'active', 'refused', 'counter_proposed', 'expired'])->default('pending');
            $table->boolean('identites_masquees')->default(true);
            $table->boolean('clause_deblocage_partiel')->default(false);
            $table->unsignedTinyInteger('rounds_negociation')->default(0);
            $table->timestamp('date_conclusion')->nullable();
            $table->timestamp('date_expiration_depot')->nullable(); // 48h après conclusion
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contrats');
    }
};
