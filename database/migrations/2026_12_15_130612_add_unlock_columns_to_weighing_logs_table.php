<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Timbang TMMIN ikut terkunci saat kanban & label berbeda, dibuka Admin dengan NIK + PIN (sama seperti packing).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('weighing_logs', function (Blueprint $table) {
            $table->foreignId('unlocked_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('unlocked_at')->nullable()->after('unlocked_by');
            $table->string('unlock_note')->nullable()->after('unlocked_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unlocked_by');
            $table->dropColumn(['unlocked_at', 'unlock_note']);
        });
    }
};
