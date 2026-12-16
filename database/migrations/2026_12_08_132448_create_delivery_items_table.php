<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Setiap scan kanban child + label stok 7L di dalam satu header (OK maupun abnormal).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('part_id')->nullable()->constrained()->comment('Part dari kanban child');
            $table->foreignId('stock_movement_id')->nullable()->constrained()->comment('Stok masuk (label 7L) yang discan');
            $table->string('status', 20)->index();
            $table->string('kanban_raw');
            $table->string('kanban_part_no', 30)->nullable();
            $table->string('label_raw');
            $table->string('label_part_no', 30)->nullable();
            $table->unsignedInteger('qty')->nullable();
            $table->unsignedSmallInteger('print_count')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('unlocked_by')->nullable()->constrained('users');
            $table->timestamp('unlocked_at')->nullable();
            $table->string('unlock_note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'unlocked_at']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_items');
    }
};
