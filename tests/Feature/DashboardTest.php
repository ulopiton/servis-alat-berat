<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_shows_the_four_cards_in_order_and_no_other_card(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))->get('/dashboard')->assertOk();

        preg_match_all('/<article.*?<p[^>]*>(.*?)<\/p>/s', $response->getContent(), $matches);
        $this->assertSame(['Pengajuan Servis', 'Work Order Disetujui', 'Servis Selesai', 'Retur Tercatat'], $matches[1]);
        $response->assertDontSee('berserial');
    }

    #[TestWith(['day'])]
    #[TestWith(['week'])]
    #[TestWith(['month'])]
    public function test_counts_only_records_in_the_selected_period(string $period): void
    {
        $this->travelTo('2026-06-15 10:00:00');
        $user = $this->userWithRole('admin');
        $this->insertServiceWithWorkOrder($user->id_user, 'SRV-1', 'WO-1', 'selesai', 'approved', 'finished', now()->toDateTimeString());
        $this->insertServiceWithWorkOrder($user->id_user, 'SRV-2', 'WO-2', 'proses', 'submitted', 'proccessed', now()->toDateTimeString());
        $this->insertServiceWithWorkOrder($user->id_user, 'SRV-3', 'WO-3', 'proses', 'approved', 'cancelled', now()->toDateTimeString());
        $this->insertServiceWithWorkOrder($user->id_user, 'SRV-4', 'WO-4', 'selesai', 'approved', 'finished', now()->subMonths(2)->toDateTimeString());
        DB::table('items')->insert(['code_item' => 'OLI', 'nama_item' => 'Oli', 'kategori_item' => 'Oli', 'satuan_item' => 'liter']);
        DB::table('stock_movements')->insert([
            ['code_item' => 'OLI', 'quantity_status' => 'out', 'quantity' => 5, 'created_at' => now()],
            ['code_item' => 'OLI', 'quantity_status' => 'returned', 'quantity' => 2, 'created_at' => now()],
        ]);

        $this->actingAs($user)->get("/dashboard?period={$period}&date=2026-06-15")
            ->assertOk()
            ->assertViewHasAll([
                'requestCount' => 3,
                'approvedWorkOrders' => 1,
                'completedServices' => 1,
                'returnTotal' => 2,
                'stockOutTotal' => 5,
            ])
            ->assertSee('Total penggunaan work order 5 unit dan catatan retur 2 unit.')
            ->assertSee('Total 3 pengajuan servis pada filter terpilih.');

        $this->actingAs($user)->get("/dashboard?period={$period}&date=2026-06-15&approval=submitted")
            ->assertViewHas('requestCount', 1);
    }

    private function insertServiceWithWorkOrder(int $userId, string $request, string $workOrder, string $status, string $approval, string $workOrderStatus, string $createdAt): void
    {
        $vehicleId = DB::table('vehicles')->insertGetId(['plat_kendaraan' => $request, 'nomor_body' => $request], 'id_vehicle');
        DB::table('service_requests')->insert([
            'request_number' => $request, 'id_vehicle' => $vehicleId, 'complaint' => 'Rem', 'servis_status' => $status,
            'created_by' => $userId, 'created_at' => $createdAt,
        ]);
        DB::table('work_orders')->insert([
            'wo_number' => $workOrder, 'request_number' => $request, 'wo_status_approval' => $approval,
            'wo_status' => $workOrderStatus, 'created_at' => $createdAt,
        ]);
    }
}
