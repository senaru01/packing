<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waktu label box pertama kali tercetak (printed_at = cetak terakhir), untuk History Scan / tracking.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('packing_logs', function (Blueprint $table) {
            $table->timestamp('first_printed_at')->nullable()->after('print_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_logs', function (Blueprint $table) {
            $table->dropColumn('first_printed_at');
        });
    }
};
