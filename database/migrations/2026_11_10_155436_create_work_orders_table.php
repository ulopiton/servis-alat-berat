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
        Schema::create('work_orders', function (Blueprint $table) {
            $table->string('wo_number', 20)->primary();
            $table->string('request_number', 20);
            $table->enum('wo_status_approval', ['draft', 'submitted', 'approved', 'rejected']);
            $table->enum('wo_status', ['proccessed', 'finished']);
            $table->timestamp('created_at');
            $table->timestamp('updated_at');

            // request_number: menampilkan data servis request
            $table->foreign('request_number', 'fk_request_wo')
                ->references('request_number')
                ->on('service_requests')
                ->onUpdate('no action')
                ->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
