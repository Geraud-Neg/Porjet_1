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
        Schema::create('blacklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('admin_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('motif');
            $table->foreignId('ticket_garantie_id')->nullable()->constrained('tickets_garantie')->onDelete('set null');
            $table->timestamps();
        });

        // Ajouter une colonne is_suspended sur les utilisateurs
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_suspended')->default(false)->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_suspended');
        });
        Schema::dropIfExists('blacklists');
    }
};
