<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot of each work order version that Accounting rejected, kept for transparent reports.
     */
    public function up(): void
    {
        Schema::create('work_order_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('wo_number', 20);
            $table->unsignedInteger('revision_no');
            $table->json('items');
            $table->string('decision', 20);
            $table->text('alasan')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at');

            $table->unique(['wo_number', 'revision_no'], 'unique_wo_revision');
            $table->foreign('wo_number', 'fk_revision_wo')
                ->references('wo_number')
                ->on('work_orders')
                ->onUpdate('no action')
                ->onDelete('no action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_revisions');
    }
};
