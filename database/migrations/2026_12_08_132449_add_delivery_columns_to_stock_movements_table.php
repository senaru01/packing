<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok keluar 7L = pengiriman: setiap label stok yang dikirim mengurangi 1 label.
 * source_movement_id unik supaya 1 label stok tidak bisa dikirim dua kali.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('delivery_item_id')->nullable()->after('packing_log_id')->constrained()->nullOnDelete();
            $table->foreignId('source_movement_id')->nullable()->unique()->after('delivery_item_id')
                ->constrained('stock_movements')->comment('Stok masuk (label) yang dikeluarkan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_movement_id');
            $table->dropConstrainedForeignId('delivery_item_id');
        });
    }
};
