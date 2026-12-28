<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_request_is_saved_without_parent_request_number(): void
    {
        $vehicleId = $this->insertVehicle();
        $this->assertFalse(Schema::hasColumn('service_requests', 'parent_request_number'));

        $response = $this->actingAs($this->userWithRole('admin'))
            ->post('/pengajuan', ['id_vehicle' => $vehicleId, 'last_km' => 1200, 'complaint' => 'Rem blong']);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', ['id_vehicle' => $vehicleId, 'last_km' => 1200, 'complaint' => 'Rem blong', 'servis_status' => 'proses']);
        $this->get($response->headers->get('Location'))->assertOk()->assertDontSee('Pengajuan sebelumnya');
    }

    public function test_create_link_opens_the_form_on_the_index_page(): void
    {
        $this->actingAs($this->userWithRole('admin'));

        $this->get('/pengajuan/create')->assertRedirect(route('pengajuan', ['create' => 1]));
        $this->get('/pengajuan?create=1')->assertOk()->assertSee('data-auto-open="true"', false);
    }

    public function test_request_can_be_edited(): void
    {
        $user = $this->userWithRole('admin');
        $vehicleId = $this->insertVehicle();
        $number = $this->insertRequest($vehicleId, $user->id_user);

        $this->actingAs($user)->get("/pengajuan/{$number}/edit")->assertOk()->assertSee('Rem');
        $this->put("/pengajuan/{$number}", ['id_vehicle' => $vehicleId, 'complaint' => 'Oli bocor'])
            ->assertRedirect(route('pengajuan.show', $number));

        $this->assertDatabaseHas('service_requests', ['request_number' => $number, 'complaint' => 'Oli bocor', 'updated_by' => $user->id_user]);
    }

    public function test_request_can_be_cancelled(): void
    {
        $user = $this->userWithRole('admin');
        $number = $this->insertRequest($this->insertVehicle(), $user->id_user);

        $this->actingAs($user)->post("/pengajuan/{$number}/cancel", ['cancel_reason' => 'Salah input'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_requests', ['request_number' => $number, 'servis_status' => 'dibatalkan', 'cancel_reason' => 'Salah input']);
    }

    public function test_work_order_can_be_created_from_a_request(): void
    {
        $user = $this->userWithRole('admin');
        $number = $this->insertRequest($this->insertVehicle(), $user->id_user);
        DB::table('items')->insert(['code_item' => 'OLI', 'nama_item' => 'Oli', 'kategori_item' => 'Oli', 'satuan_item' => 'liter']);

        $this->actingAs($user)->post('/work-orders', [
            'request_number' => $number,
            'tanggal_pengajuan' => now()->toDateString(),
            'items' => [['code_item' => 'OLI', 'quantity' => 2]],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('work_orders', ['request_number' => $number, 'wo_status_approval' => 'submitted']);
    }

    public function test_vehicle_with_a_finished_service_can_get_a_new_request(): void
    {
        $user = $this->userWithRole('admin');
        $vehicleId = $this->insertVehicle();
        $finished = $this->insertRequest($vehicleId, $user->id_user, 'selesai');

        $this->actingAs($user);
        $this->get("/pengajuan/{$finished}")->assertOk()->assertDontSee('lanjutan');
        $this->get('/pengajuan')->assertOk()->assertDontSee('lanjutan')->assertSee('BE 1 A · BD-1');
        $this->post('/pengajuan', ['id_vehicle' => $vehicleId, 'complaint' => 'Servis berikutnya'])->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('service_requests')->where('id_vehicle', $vehicleId)->count());
    }

    public function test_vehicle_with_a_running_service_is_rejected(): void
    {
        $user = $this->userWithRole('admin');
        $vehicleId = $this->insertVehicle();
        $this->insertRequest($vehicleId, $user->id_user);

        $this->actingAs($user)->post('/pengajuan', ['id_vehicle' => $vehicleId, 'complaint' => 'Lagi'])->assertSessionHasErrors('id_vehicle');

        $this->assertDatabaseCount('service_requests', 1);
    }

    private function insertVehicle(): int
    {
        return DB::table('vehicles')->insertGetId(['plat_kendaraan' => 'BE 1 A', 'nomor_body' => 'BD-1'], 'id_vehicle');
    }

    private function insertRequest(int $vehicleId, int $userId, string $status = 'proses'): string
    {
        DB::table('service_requests')->insert([
            'request_number' => 'SRV-20260101-AAAAA01', 'id_vehicle' => $vehicleId, 'complaint' => 'Rem',
            'servis_status' => $status, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return 'SRV-20260101-AAAAA01';
    }
}
