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
        Schema::create('items', function (Blueprint $table) {
            $table->string('code_item', 20)->primary();
            $table->string('nama_item');
            $table->string('kategori_item');
            $table->string('satuan_item', 20);
            $table->boolean('is_serialized')->default(false);
            // Serialized items: number of units in stock. Non-serialized items stay at 0 (usage is reported only).
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('reserved_stock')->default(0);
            // Deactivated instead of deleted so reported history stays intact.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
