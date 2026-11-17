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
        Schema::create('service_requests', function (Blueprint $table) {
            $table->string('request_number', 20)->primary();
            $table->unsignedBigInteger('id_vehicle');
            $table->unsignedBigInteger('id_mechanic');
            $table->text('keluhan');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('posted_at');
            
            //vehicle: plat kendaraan, nomor body, merek kendaraan, nama supir, nik supir.
            $table->foreign('id_vehicle', 'fk_vehicle_sr')
                ->references('id_vehicle')
                ->on('vehicles')
                ->onDelete('no action')
                ->onUpdate('no action');
            
            //mechanic: nama mekanik, nik.
            $table->foreign('id_mechanic', 'fk_mechanic_sr')
                ->references('id_mechanic')
                ->on('mechanics')
                ->onDelete('no action')
                ->onUpdate('no action');    
            
            // created, posted, uppdated: nama user.
            $table->foreign('created_by', 'fk_created_by')
                ->references('id_user')
                ->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('posted_by', 'fk_posted_by')
                ->references('id_user')
                ->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('updated_by', 'fk_updated_by')
                ->references('id_user')
                ->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
