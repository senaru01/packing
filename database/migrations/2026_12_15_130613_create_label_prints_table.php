<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak setiap label yang dicetak (label box, label anakan / special, label konfirmasi 7L), termasuk cetak ulang.
 * Kanban & label internal pasangannya disalin supaya tracer tetap utuh.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('label_prints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('app', 20)->index();
            $table->string('type', 20)->index();
            $table->foreignId('packing_log_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('tag_no')->nullable();
            $table->unsignedSmallInteger('print_no')->default(1)->comment('1 = cetak pertama, >1 = cetak ulang');
            $table->string('part_no')->nullable()->index();
            $table->unsignedInteger('qty')->nullable();
            $table->text('qr_content');
            $table->string('kanban_raw')->nullable();
            $table->string('label_raw')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('label_prints');
    }
};
