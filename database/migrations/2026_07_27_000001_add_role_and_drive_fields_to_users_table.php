<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('dosen')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('drive_root_folder_id')->nullable()->after('is_active');
            $table->string('drive_connection_status')->nullable()->after('drive_root_folder_id');
            $table->text('drive_connection_message')->nullable()->after('drive_connection_status');
            $table->timestamp('drive_last_checked_at')->nullable()->after('drive_connection_message');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'is_active',
                'drive_root_folder_id',
                'drive_connection_status',
                'drive_connection_message',
                'drive_last_checked_at',
            ]);
        });
    }
};
