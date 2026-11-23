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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id('id_vehicle');
            $table->string('plat_kendaraan', 11)->unique();
            $table->string('nomor_body', 11)->unique();
            $table->string('merek_kendaraan')->nullable();
            $table->unsignedBigInteger('id_driver')->nullable();
            // Deactivated instead of deleted so reported history stays intact.
            $table->boolean('is_active')->default(true);

            // driver: nama driver
            $table->foreign('id_driver', 'fk_vehicle_driver')
                ->references('id_driver')
                ->on('drivers')
                ->onUpdate('no action')
                ->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
