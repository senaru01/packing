<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok export 7L (Timur Tengah): setiap label special yang tercetak = 1 kantong stok masuk.
 * Stok keluar (proses pencampuran) menyusul.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained();
            $table->foreignId('packing_log_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 10)->default('in')->index()->comment('in = label special tercetak, out = menyusul');
            $table->unsignedSmallInteger('tag_no')->nullable()->comment('Nomor label special (kantong ke-)');
            $table->integer('bags')->comment('Jumlah kantong / label, negatif untuk keluar');
            $table->integer('qty')->comment('Jumlah pcs, negatif untuk keluar');
            $table->string('qr_content')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['packing_log_id', 'tag_no']);
            $table->index(['part_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
