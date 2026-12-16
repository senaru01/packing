<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->string('part_no', 30)->unique()->comment('Part no customer (hasil parsing QR E-Kanban)');
            $table->string('adm_code', 20)->default('-00-KZ');
            $table->string('part_name')->nullable();
            $table->string('unique_no', 30)->nullable();
            $table->string('label_pattern', 40)->comment('Part no yang diharapkan di label internal, boleh wildcard * / ?');
            $table->unsignedInteger('qty_per_box')->default(0);
            $table->string('box_type', 30)->nullable();
            $table->string('customer', 50)->default('PT ADM');
            $table->unsignedSmallInteger('cycle_time_seconds')->default(0)->comment('Jeda sebelum label tercetak');
            $table->string('unique_step', 20)->nullable();
            $table->unsignedInteger('special_packing_qty')->nullable();
            $table->string('special_packing_type', 50)->nullable();
            $table->string('anti_rust_oil', 30)->nullable()->comment('SEBELUM PACKING / SESUDAH PACKING');
            $table->unsignedSmallInteger('tag_count')->default(0)->comment('Jumlah tag packing spesial');
            $table->string('illustration')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('part_keypoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->string('material', 100)->nullable();
            $table->string('packing_type', 50)->nullable();
            $table->unsignedInteger('qty')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();

            $table->unique(['part_id', 'sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('part_keypoints');
        Schema::dropIfExists('parts');
    }
};
