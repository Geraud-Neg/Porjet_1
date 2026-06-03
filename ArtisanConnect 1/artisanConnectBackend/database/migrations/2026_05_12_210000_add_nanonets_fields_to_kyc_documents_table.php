<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_documents', function (Blueprint $table) {
            $table->string('external_file_id')->nullable()->after('chemin_fichier');
            $table->string('external_job_id')->nullable()->after('external_file_id');
            $table->string('webhook_last_hash', 64)->nullable()->after('external_job_id');

            $table->index('external_file_id');
            $table->index('external_job_id');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_documents', function (Blueprint $table) {
            $table->dropIndex(['external_file_id']);
            $table->dropIndex(['external_job_id']);
            $table->dropColumn(['external_file_id', 'external_job_id', 'webhook_last_hash']);
        });
    }
};

