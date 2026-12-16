<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master Header 7L: isi part yang wajib ada di 1 kanban header customer.
 * Barcode header "5007-1-811C-AR-C4-108" dikunci dengan destination + case code + box no (2 huruf lot berubah-ubah).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('delivery_headers', function (Blueprint $table) {
            $table->id();
            $table->string('destination', 10)->comment('mis. 811C');
            $table->string('case_code', 5)->comment('mis. C4');
            $table->string('box_no', 5)->comment('Angka di akhir barcode header, mis. 108');
            $table->string('match_rule', 5)->default('all')->comment('all = semua part, any = salah satu part (OR)');
            $table->string('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['destination', 'case_code', 'box_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_headers');
    }
};
