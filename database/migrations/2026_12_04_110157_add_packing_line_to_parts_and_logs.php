<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aplikasi ke-2: TMMIN CEVD. Part no boleh kembar antar customer, part TMMIN dicari dari kode kanban.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropUnique(['part_no']);
            $table->index('part_no');
            $table->string('line', 10)->default('adm')->after('id')->index();
            $table->string('kanban_code', 30)->nullable()->unique()->after('part_no')->comment('QR kanban TMMIN (kolom "QR Code" sheet CEVD)');
            $table->string('dock', 10)->nullable()->after('adm_code');
        });

        Schema::table('packing_logs', function (Blueprint $table) {
            $table->string('line', 10)->default('adm')->after('part_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_logs', function (Blueprint $table) {
            $table->dropColumn('line');
        });

        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn(['line', 'kanban_code', 'dock']);
            $table->dropIndex(['part_no']);
            $table->unique('part_no');
        });
    }
};
