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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id('id_sm');
            $table->string('wo_number', 20)->nullable(); // Kosong untuk stok masuk (unit serial baru)
            $table->string('code_item', 20);
            $table->string('serial_number', 30)->nullable();
            // in: unit masuk, out: dipakai work order selesai, returned: retur dari work order
            $table->enum('quantity_status', ['in', 'out', 'returned'])->default('out');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('return_reason', 500)->nullable();
            $table->timestamp('created_at')->useCurrent(); // atau ->nullable()

            // Foreign Keys
            $table->foreign('wo_number', 'fk_stock_wo')
                ->references('wo_number')
                ->on('work_orders')
                ->onUpdate('no action')
                ->onDelete('no action');

            $table->foreign('code_item', 'fk_stock_item')
                ->references('code_item')
                ->on('items')
                ->onUpdate('no action')
                ->onDelete('no action');

            $table->foreign('serial_number', 'fk_stock_serial')
                ->references('serial_number')
                ->on('item_units')
                ->onUpdate('no action')
                ->onDelete('set null');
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
