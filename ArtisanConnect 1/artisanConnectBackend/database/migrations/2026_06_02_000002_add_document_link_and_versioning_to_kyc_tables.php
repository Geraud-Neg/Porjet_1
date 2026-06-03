<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_documents', function (Blueprint $table) {
            $table->unsignedInteger('submission_version')->default(1)->after('type_document');
            $table->foreignId('replaces_document_id')->nullable()->after('submission_version')->constrained('kyc_documents')->nullOnDelete();
        });

        Schema::table('kyc_decisions', function (Blueprint $table) {
            $table->foreignId('kyc_document_id')->nullable()->after('artisan_id')->constrained('kyc_documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kyc_decisions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kyc_document_id');
        });

        Schema::table('kyc_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replaces_document_id');
            $table->dropColumn('submission_version');
        });
    }
};
