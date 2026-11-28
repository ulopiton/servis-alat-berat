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
        Schema::create('service_requests', function (Blueprint $table) {
            $table->string('request_number', 20)->primary();
            $table->string('parent_request_number', 20)->nullable();
            $table->unsignedBigInteger('id_vehicle');
            $table->string('driver_name')->nullable();
            $table->unsignedInteger('last_km')->nullable();
            $table->text('complaint');
            $table->string('department')->nullable();
            $table->enum('servis_request_status', ['draft', 'diajukan', 'diterima', 'ditolak'])->default('diterima');
            $table->enum('servis_status', ['proses', 'selesai', 'dibatalkan'])->default('proses');
            $table->text('note')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            // Mendukung filter status + urutan tanggal pada daftar pengajuan.
            $table->index(['servis_status', 'created_at'], 'service_requests_status_created_at_index');

            // vehicle: plat kendaraan, nomor body, merek kendaraan, nama supir, nik supir.
            $table->foreign('id_vehicle', 'fk_vehicle_sr')
                ->references('id_vehicle')
                ->on('vehicles')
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

            $table->foreign('parent_request_number')
                ->references('request_number')
                ->on('service_requests')
                ->nullOnDelete();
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
