<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Part (kanban child) yang ada di 1 Master Header 7L. Part no disimpan seperti di kanban customer (mis. 82715-0K461-00).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('delivery_header_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_header_id')->constrained()->cascadeOnDelete();
            $table->string('part_no', 30);
            $table->string('part_name')->nullable();
            $table->timestamps();

            $table->unique(['delivery_header_id', 'part_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_header_parts');
    }
};
