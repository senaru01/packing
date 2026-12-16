<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok 7L: batas min / max (dalam label) dan alamat rak untuk perintah cek & isi stok.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->unsignedInteger('stock_min')->nullable()->after('tag_count')->comment('Stok 7L minimum (label)');
            $table->unsignedInteger('stock_max')->nullable()->after('stock_min')->comment('Stok 7L maksimum (label)');
            $table->string('rack_address', 30)->nullable()->after('stock_max')->comment('Alamat rak stok 7L');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn(['stock_min', 'stock_max', 'rack_address']);
        });
    }
};
