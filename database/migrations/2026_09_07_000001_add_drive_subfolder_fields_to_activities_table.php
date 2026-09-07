<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('drive_dasar_folder_id')->nullable()->after('drive_folder_url');
            $table->string('drive_dasar_folder_url')->nullable()->after('drive_dasar_folder_id');
            $table->string('drive_bukti_folder_id')->nullable()->after('drive_dasar_folder_url');
            $table->string('drive_bukti_folder_url')->nullable()->after('drive_bukti_folder_id');
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn([
                'drive_dasar_folder_id',
                'drive_dasar_folder_url',
                'drive_bukti_folder_id',
                'drive_bukti_folder_url',
            ]);
        });
    }
};
