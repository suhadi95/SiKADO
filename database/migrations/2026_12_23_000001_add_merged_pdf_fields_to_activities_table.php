<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('merged_pdf_file_id')->nullable()->after('drive_sync_failed');
            $table->string('merged_pdf_file_url')->nullable()->after('merged_pdf_file_id');
            $table->string('merged_pdf_file_name')->nullable()->after('merged_pdf_file_url');
            $table->timestamp('merged_pdf_generated_at')->nullable()->after('merged_pdf_file_name');
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn([
                'merged_pdf_file_id',
                'merged_pdf_file_url',
                'merged_pdf_file_name',
                'merged_pdf_generated_at',
            ]);
        });
    }
};
