<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrat_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->constrained('users');
            $table->foreignId('artisan_id')->constrained('users');
            $table->decimal('montant_total', 12, 2);
            $table->decimal('montant_commission', 12, 2); // 15%
            $table->decimal('montant_artisan', 12, 2);    // 85%
            $table->string('fedapay_transaction_id')->nullable();
            $table->enum('statut', ['en_attente', 'bloque', 'libere', 'rembourse'])->default('en_attente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
