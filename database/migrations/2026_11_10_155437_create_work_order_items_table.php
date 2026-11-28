<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('work_order_items', function (Blueprint $table) {
            $table->id('id_wo_item');
            $table->string('wo_number', 20);
            $table->string('code_item', 20);
            $table->string('serial_number', 30)->nullable();
            $table->integer('quantity');

            $table->index('wo_number', 'work_order_items_wo_number_index');
            $table->unique(
                ['wo_number', 'code_item', 'serial_number'],
                'unique_wo_item_serial',
            );

            $table->foreign('wo_number', 'fk_wo_item')
                ->references('wo_number')
                ->on('work_orders')
                ->onUpdate('no action')
                ->onDelete('no action');

            $table->foreign('code_item', 'fk_item_wo')
                ->references('code_item')
                ->on('items')
                ->onUpdate('no action')
                ->onDelete('no action');
            $table->foreign('serial_number', 'fk_serial_wo')
                ->references('serial_number')
                ->on('item_units')
                ->onUpdate('no action')
                ->onDelete('no action');
            $table->index('serial_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_order_items');
    }
};
