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
        Schema::create('packing_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('part_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->index();
            $table->string('ekanban_raw', 255);
            $table->string('ekanban_hash', 64)->index()->comment('sha256 QR E-Kanban untuk cek scan ganda');
            $table->string('label_raw', 255);
            $table->string('module_no', 30)->nullable();
            $table->string('ekanban_part_no', 30)->nullable();
            $table->string('label_part_no', 30)->nullable();
            $table->unsignedInteger('qty')->nullable();
            $table->string('casemark')->nullable()->comment('Isi QR di label hasil print');
            $table->unsignedSmallInteger('special_tags_printed')->default(0);
            $table->unsignedSmallInteger('print_count')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('unlocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('unlocked_at')->nullable();
            $table->string('unlock_note')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packing_logs');
    }
};
