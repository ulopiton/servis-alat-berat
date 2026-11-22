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
        Schema::create('item_units', function (Blueprint $table) {
            $table->string('serial_number', 30)->primary();
            $table->string('code_item', 20);
            $table->integer('tahun_produksi');
            $table->enum('status', ['available', 'reserved', 'used'])
                ->default('available');
            $table->timestamps();

            // item: nama item, kategori item, satuan item
            $table->foreign('code_item', 'fk_unit_item')
                ->references('code_item')
                ->on('items')
                ->onDelete('no action')
                ->onUpdate('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_units');
    }
};
