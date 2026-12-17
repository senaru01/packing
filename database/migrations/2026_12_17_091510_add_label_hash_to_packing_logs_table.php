<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hash QR label internal (sha256) untuk menolak label internal yang discan 2x di semua line.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('packing_logs', function (Blueprint $table) {
            $table->string('label_hash', 64)->nullable()->index()->after('label_raw')
                ->comment('sha256 QR label internal untuk cek scan ganda');
        });

        DB::table('packing_logs')->select(['id', 'label_raw'])->orderBy('id')->chunkById(500, function ($logs): void {
            foreach ($logs as $log) {
                DB::table('packing_logs')->where('id', $log->id)->update(['label_hash' => hash('sha256', (string) $log->label_raw)]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_logs', function (Blueprint $table) {
            $table->dropIndex(['label_hash']);
            $table->dropColumn('label_hash');
        });
    }
};
