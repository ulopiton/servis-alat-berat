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
        Schema::create('approval', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('accounting_id');
            $table->string('wo_number', 20);
            $table->enum('approval_decision', ['approved', 'rejected']);
            $table->text('alasan')->nullable();
            $table->timestamp('decided_at');
            // $table->timestamps();

            $table->foreign('wo_number', 'fk_approval_wo')
                ->references('wo_number')
                ->on('work_orders')
                ->onUpdate('no action')
                ->onDelete('no action');

            $table->foreign('accounting_id', 'fk_app_accounting')
                ->references('id_user')
                ->on('users')
                ->onUpdate('no action')
                ->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval');
    }
};
