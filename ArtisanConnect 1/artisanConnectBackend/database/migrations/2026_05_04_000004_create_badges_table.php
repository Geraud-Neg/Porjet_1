<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_id')->constrained()->onDelete('cascade');
            $table->unsignedTinyInteger('niveau'); // 1 = Agréé, 2 = Confirmé
            $table->text('motif')->nullable();
            $table->foreignId('attribue_par')->nullable()->constrained('users');
            $table->timestamp('attribue_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
