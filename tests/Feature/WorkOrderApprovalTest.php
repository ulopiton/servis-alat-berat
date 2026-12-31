<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkOrderApprovalTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const REQUEST = 'SRV-20260101-AAAAA01';

    private User $admin;

    private User $accounting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userWithRole('admin');
        $this->accounting = $this->userWithRole('accounting');

        $vehicleId = DB::table('vehicles')->insertGetId(['plat_kendaraan' => 'BE 1 A', 'nomor_body' => 'BD-1'], 'id_vehicle');
        DB::table('service_requests')->insert([
            'request_number' => self::REQUEST, 'id_vehicle' => $vehicleId, 'complaint' => 'Rem',
            'servis_request_status' => 'diterima', 'servis_status' => 'proses',
            'created_by' => $this->admin->id_user, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('items')->insert([
            'code_item' => 'BAN', 'nama_item' => 'Ban', 'kategori_item' => 'Ban', 'satuan_item' => 'pcs',
            'is_serialized' => true, 'stock' => 1,
        ]);
        DB::table('item_units')->insert(['serial_number' => 'SN-1', 'code_item' => 'BAN', 'status' => 'available', 'tahun_produksi' => 2026]);
    }

    public function test_approval_completes_the_work_order_and_closes_the_request(): void
    {
        $number = $this->createWorkOrder();
        $this->approve($number)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('work_orders', ['wo_number' => $number, 'wo_status_approval' => 'approved', 'completed_by' => $this->accounting->id_user]);
        $this->assertDatabaseHas('item_units', ['serial_number' => 'SN-1', 'status' => 'used']);
        $this->assertDatabaseHas('stock_movements', ['wo_number' => $number, 'quantity_status' => 'out']);
        $this->assertDatabaseHas('service_requests', ['request_number' => self::REQUEST, 'servis_status' => 'selesai']);
        $this->actingAs($this->admin)->get('/work-orders')->assertOk()->assertSee('Disetujui')->assertDontSee('data-cancel-action', false);
    }

    public function test_approved_work_order_cannot_be_cancelled_or_resubmitted(): void
    {
        $number = $this->createWorkOrder();
        $this->approve($number);

        $this->actingAs($this->admin)->post("/work-orders/{$number}/cancel", ['cancel_reason' => 'Salah input'])
            ->assertSessionHasErrorsIn('cancel', 'cancel_reason');
        $this->put("/work-orders/{$number}", $this->payload())->assertSessionHasErrors('request_number');

        $this->assertDatabaseHas('work_orders', ['wo_number' => $number, 'cancelled_at' => null, 'wo_status_approval' => 'approved']);
    }

    public function test_approval_is_rolled_back_when_stock_cannot_be_issued(): void
    {
        $number = $this->createWorkOrder();
        DB::table('item_units')->where('serial_number', 'SN-1')->update(['status' => 'available']);

        $this->approve($number)->assertSessionHasErrors('status');

        $this->assertDatabaseHas('work_orders', ['wo_number' => $number, 'wo_status_approval' => 'submitted']);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('approval', 0);
    }

    public function test_request_allows_only_one_work_order_until_it_is_cancelled(): void
    {
        $number = $this->createWorkOrder();

        $this->post('/work-orders', $this->payload())->assertSessionHasErrors('request_number');
        $this->assertDatabaseCount('work_orders', 1);

        $this->post("/work-orders/{$number}/cancel", ['cancel_reason' => 'Salah input'])->assertSessionHasNoErrors();
        $this->post('/work-orders', $this->payload())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('work_orders', 2);
        $this->get('/work-orders')->assertOk()->assertSee('Dibatalkan');
    }

    public function test_rejected_work_order_can_be_resubmitted(): void
    {
        $number = $this->createWorkOrder();
        $this->actingAs($this->accounting)->post("/approvals/{$number}/decision", ['approval_decision' => 'rejected', 'alasan' => 'Kurang'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->put("/work-orders/{$number}", $this->payload())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('work_orders', ['wo_number' => $number, 'wo_status_approval' => 'submitted']);
    }

    private function payload(): array
    {
        return [
            'request_number' => self::REQUEST,
            'tanggal_pengajuan' => now()->toDateString(),
            'items' => [['code_item' => 'BAN', 'serial_number' => 'SN-1', 'quantity' => 1]],
        ];
    }

    private function createWorkOrder(): string
    {
        $this->actingAs($this->admin)->post('/work-orders', $this->payload())->assertSessionHasNoErrors();

        return DB::table('work_orders')->whereNull('cancelled_at')->value('wo_number');
    }

    private function approve(string $number)
    {
        return $this->actingAs($this->accounting)->post("/approvals/{$number}/decision", ['approval_decision' => 'approved']);
    }
}
