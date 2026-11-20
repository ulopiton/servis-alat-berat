<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add indexes supporting the common filters and ordering on the
     * service requests listing (status filter + created_at ordering).
     */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->index(['servis_status', 'created_at'], 'service_requests_status_created_at_index');
            $table->index('id_vehicle', 'service_requests_id_vehicle_index');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropIndex('service_requests_status_created_at_index');
            $table->dropIndex('service_requests_id_vehicle_index');
        });
    }
};
