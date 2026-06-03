<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('address_city')->nullable()->after('description');
            $table->string('address_street')->nullable()->after('address_city');
            $table->date('booking_date')->nullable()->after('address_street');
            $table->string('booking_time')->nullable()->after('booking_date');
            $table->decimal('price_total', 15, 2)->default(0)->after('booking_time');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['address_city', 'address_street', 'booking_date', 'booking_time', 'price_total']);
        });
    }
};
