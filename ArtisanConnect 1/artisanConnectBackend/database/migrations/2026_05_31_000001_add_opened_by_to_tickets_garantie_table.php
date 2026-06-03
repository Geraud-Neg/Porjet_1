<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets_garantie', function (Blueprint $table) {
            $table->enum('opened_by', ['client', 'artisan'])->nullable()->after('motif_litige');
            $table->foreignId('opened_by_user_id')->nullable()->after('opened_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets_garantie', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opened_by_user_id');
            $table->dropColumn('opened_by');
        });
    }
};
