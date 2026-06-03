<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contre_propositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrat_id')->constrained()->onDelete('cascade');
            $table->foreignId('propose_par')->constrained('users');
            $table->text('scope_travaux')->nullable();
            $table->decimal('montant', 12, 2);
            $table->unsignedInteger('delai_jours');
            $table->text('commentaire')->nullable();
            $table->enum('statut', ['pending', 'accepted', 'refused'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contre_propositions');
    }
};
