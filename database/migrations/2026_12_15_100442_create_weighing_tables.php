<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menu TIMBANG TMMIN (pengganti Form Timbangan Ekport.xlsb):
 * - weighing_parts : master standar timbang per kode kanban (sheet "Database")
 * - weighing_logs  : 1 box = scan kanban + label internal, lalu timbang (sheet "RecordAll")
 * - weighing_attempts : setiap percobaan timbang / hitung manual untuk box tersebut
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('weighing_parts', function (Blueprint $table) {
            $table->id();
            $table->string('kanban_code', 30)->unique()->comment('QR kanban TMMIN');
            $table->string('part_no', 30)->index();
            $table->string('part_name')->nullable();
            $table->string('label_pattern', 40)->comment('Part no di label internal, boleh wildcard * / ?');
            $table->unsignedInteger('qty_per_box');
            $table->decimal('weight_per_box', 10, 2)->comment('Berat standar 1 box (gram)');
            $table->decimal('weight_min', 10, 2);
            $table->decimal('weight_max', 10, 2);
            $table->decimal('weight_per_pcs', 10, 3)->nullable()->comment('Untuk estimasi qty dari berat');
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('weighing_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('weighing_part_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->index()->comment('ok / mismatch / unregistered (hasil scan kanban vs label)');
            $table->string('result', 10)->nullable()->index()->comment('pending / ok / manual (hasil timbang)');
            $table->string('kanban_raw');
            $table->string('kanban_code', 30)->nullable();
            $table->string('label_raw');
            $table->string('label_part_no', 30)->nullable();
            $table->unsignedInteger('qty')->nullable();
            $table->decimal('weight_min', 10, 2)->nullable()->comment('Standar disalin saat scan');
            $table->decimal('weight_max', 10, 2)->nullable();
            $table->decimal('weight_per_box', 10, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('weighing_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weighing_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('result', 15)->comment('ok / ng / manual_ok / manual_ng');
            $table->decimal('weight', 10, 2)->nullable()->comment('Hasil timbang (gram)');
            $table->unsignedInteger('manual_qty')->nullable()->comment('Hasil hitung manual satu per satu (pcs)');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weighing_attempts');
        Schema::dropIfExists('weighing_logs');
        Schema::dropIfExists('weighing_parts');
    }
};
