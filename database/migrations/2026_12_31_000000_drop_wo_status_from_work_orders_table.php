<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Approval now completes a work order, so the separate work status is redundant:
     * completed = approved, cancelled = cancelled_at is filled.
     */
    public function up(): void
    {
        $pending = DB::table('work_orders')->where('wo_status', 'proccessed')
            ->where('wo_status_approval', 'approved')->pluck('wo_number');

        if ($pending->isNotEmpty()) {
            throw new RuntimeException('Selesaikan dulu work order yang sudah disetujui sebelum migrasi (stoknya belum keluar): '.$pending->implode(', '));
        }

        DB::table('work_orders')->where('wo_status', 'cancelled')->whereNull('cancelled_at')
            ->update(['cancelled_at' => DB::raw('updated_at')]);
        DB::table('work_orders')->where('wo_status', 'finished')->whereNull('completed_at')
            ->update(['completed_at' => DB::raw('updated_at')]);

        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn('wo_status');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->enum('wo_status', ['proccessed', 'finished', 'cancelled'])->default('proccessed');
        });

        DB::table('work_orders')->whereNotNull('completed_at')->update(['wo_status' => 'finished']);
        DB::table('work_orders')->whereNotNull('cancelled_at')->update(['wo_status' => 'cancelled']);
    }
};
