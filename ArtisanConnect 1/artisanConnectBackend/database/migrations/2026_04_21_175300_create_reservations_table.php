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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('artisan_id')->constrained('users')->onDelete('cascade');
            $table->string('address_street');
            $table->string('address_city');
            $table->string('address_postal_code')->nullable();
            $table->text('problem_description');
            $table->text('media_urls')->nullable();
            $table->date('booking_date');
            $table->string('booking_time');
            $table->string('service_type');
            $table->decimal('price_base', 10, 2)->default(0);
            $table->decimal('price_travel', 10, 2)->default(0);
            $table->decimal('price_platform', 10, 2)->default(0);
            $table->decimal('price_total', 10, 2)->default(0);
            $table->string('status')->default('en_attente_artisan'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
