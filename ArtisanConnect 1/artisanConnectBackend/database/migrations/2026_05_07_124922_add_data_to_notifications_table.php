<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->json('data')->nullable(); // colonne attendue par Laravel
            $table->timestamp('read_at')->nullable(); // optionnel, pour marquer comme lu
            $table->unsignedBigInteger('notifiable_id')->nullable(); // identifiant de l’utilisateur
            $table->string('notifiable_type')->nullable(); // type du modèle (ex: App\Models\User)
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['data','read_at','notifiable_id','notifiable_type']);
        });
    }
};
