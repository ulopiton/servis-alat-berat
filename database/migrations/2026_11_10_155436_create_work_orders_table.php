<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->string('wo_number', 20)->primary();
            // Satu pengajuan servis dapat memiliki beberapa work order; aplikasi dan unique index
            // active_request_number (MySQL) menjaga hanya satu yang aktif (bukan cancelled).
            $table->string('request_number', 20)->index();
            $table->enum('wo_status_approval', ['draft', 'submitted', 'approved', 'rejected']);
            $table->enum('wo_status', ['proccessed', 'finished', 'cancelled']);
            $table->unsignedBigInteger('mechanic_name')->nullable(); // menyimpan id_mechanic
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            // request_number: menampilkan data servis request
            $table->foreign('request_number', 'fk_request_wo')
                ->references('request_number')
                ->on('service_requests')
                ->onUpdate('no action')
                ->onDelete('no action');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE work_orders
                    ADD COLUMN active_request_number VARCHAR(20)
                        GENERATED ALWAYS AS (IF(wo_status = \'cancelled\', NULL, request_number)) STORED,
                    ADD UNIQUE INDEX uq_work_orders_active_request (active_request_number)'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
