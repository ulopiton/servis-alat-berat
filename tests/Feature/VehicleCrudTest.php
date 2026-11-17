<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VehicleCrudTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table): void {
            $table->id('id_user');
            $table->string('username', 20)->unique();
            $table->string('password');
            $table->string('role');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');
            $table->unsignedBigInteger('posted_by');
            $table->timestamps();
        });

        $adminId = DB::table('users')->insertGetId([
            'username' => 'admin',
            'password' => Hash::make('admin-secret'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');
        $this->actingAs(User::query()->findOrFail($adminId));

        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id('id_vehicle');
            $table->string('plat_kendaraan', 11)->unique();
            $table->string('nomor_body', 11)->unique();
            $table->string('merek_kendaraan');
            $table->string('owner_kendaraan');
            $table->timestamps();
        });
    }

    public function test_vehicle_can_be_created_updated_and_deleted(): void
    {
        $this->post(route('vehicles.store'), [
            'plat_kendaraan' => 'B1234CD',
            'nomor_body' => 'BODY123',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
        ])->assertRedirect(route('vehicles.index'));

        $vehicle = DB::table('vehicles')->where('plat_kendaraan', 'B 1234 CD')->first();
        $this->assertNotNull($vehicle);

        $this->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('B 1234 CD')
            ->assertSee('BODY123')
            ->assertSee('Toyota')
            ->assertSee('Operasional');
        $this->get(route('vehicles.create'))->assertOk()->assertSee('Tambah Kendaraan');
        $this->get(route('vehicles.edit', $vehicle->id_vehicle))->assertOk()->assertSee('Edit Kendaraan');

        $this->put(route('vehicles.update', $vehicle->id_vehicle), [
            'plat_kendaraan' => 'B5678EF',
            'nomor_body' => 'BODY456',
            'merek_kendaraan' => 'Mitsubishi',
            'owner_kendaraan' => 'Logistik',
        ])->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseHas('vehicles', [
            'id_vehicle' => $vehicle->id_vehicle,
            'plat_kendaraan' => 'B 5678 EF',
            'nomor_body' => 'BODY456',
            'merek_kendaraan' => 'Mitsubishi',
            'owner_kendaraan' => 'Logistik',
        ]);

        $this->delete(route('vehicles.destroy', $vehicle->id_vehicle))
            ->assertRedirect(route('vehicles.index'));
        $this->assertDatabaseMissing('vehicles', ['id_vehicle' => $vehicle->id_vehicle]);
    }

    public function test_vehicle_index_uses_modals_and_reopens_the_submitted_form_after_validation_errors(): void
    {
        $vehicleId = DB::table('vehicles')->insertGetId([
            'plat_kendaraan' => 'B1234CD',
            'nomor_body' => 'BODY123',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_vehicle');

        $this->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('data-modal-open="create-vehicle-modal"', false)
            ->assertSee('data-modal-open="edit-vehicle-modal-' . $vehicleId . '"', false)
            ->assertSee('data-original-value="B1234CD"', false)
            ->assertSee('data-original-value="BODY123"', false)
            ->assertSee('data-original-value="Toyota"', false)
            ->assertSee('data-original-value="Operasional"', false);

        $createResponse = $this->followingRedirects()->from(route('vehicles.index'))->post(route('vehicles.store'), [
            'editing_vehicle_id' => '',
            'plat_kendaraan' => '',
            'nomor_body' => '',
            'merek_kendaraan' => '',
            'owner_kendaraan' => '',
        ])->assertOk();

        $this->assertMatchesRegularExpression(
            '/<dialog id="create-vehicle-modal"[^>]*data-auto-open="true"/s',
            $createResponse->getContent(),
        );

        $editResponse = $this->followingRedirects()->from(route('vehicles.index'))->put(route('vehicles.update', $vehicleId), [
            'editing_vehicle_id' => $vehicleId,
            'plat_kendaraan' => '',
            'nomor_body' => '',
            'merek_kendaraan' => '',
            'owner_kendaraan' => '',
        ])->assertOk();

        $this->assertMatchesRegularExpression(
            '/<dialog id="edit-vehicle-modal-' . $vehicleId . '"[^>]*data-auto-open="true"/s',
            $editResponse->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<dialog id="create-vehicle-modal"[^>]*data-auto-open="true"/s',
            $editResponse->getContent(),
        );
    }

    public function test_vehicle_fields_must_be_unique_and_complete(): void
    {
        DB::table('vehicles')->insert([
            'plat_kendaraan' => 'B1234CD',
            'nomor_body' => 'BODY123',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from(route('vehicles.create'))->post(route('vehicles.store'), [
            'plat_kendaraan' => 'B1234CD',
            'nomor_body' => 'BODY123',
            'merek_kendaraan' => '',
            'owner_kendaraan' => '',
        ])->assertRedirect(route('vehicles.create'))
            ->assertSessionHasErrors(['plat_kendaraan', 'nomor_body', 'merek_kendaraan', 'owner_kendaraan']);
    }

    public function test_vehicle_identifiers_accept_up_to_eleven_characters(): void
    {
        $this->post(route('vehicles.store'), [
            'plat_kendaraan' => 'B1234567890',
            'nomor_body' => 'BODY1234567',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
        ])->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseHas('vehicles', [
            'plat_kendaraan' => 'B1234567890',
            'nomor_body' => 'BODY1234567',
        ]);

        $this->from(route('vehicles.create'))->post(route('vehicles.store'), [
            'plat_kendaraan' => 'B12345678901',
            'nomor_body' => 'BODY12345678',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
        ])->assertRedirect(route('vehicles.create'))
            ->assertSessionHasErrors(['plat_kendaraan', 'nomor_body']);
    }

    public function test_license_plate_is_formatted_and_uniqueness_uses_formatted_value(): void
    {
        $this->post(route('vehicles.store'), [
            'plat_kendaraan' => 'be1234abc',
            'nomor_body' => 'BODY123',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
        ])->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseHas('vehicles', [
            'plat_kendaraan' => 'BE 1234 ABC',
        ]);

        $this->from(route('vehicles.create'))->post(route('vehicles.store'), [
            'plat_kendaraan' => 'BE 1234 ABC',
            'nomor_body' => 'BODY456',
            'merek_kendaraan' => 'Mitsubishi',
            'owner_kendaraan' => 'Logistik',
        ])->assertRedirect(route('vehicles.create'))
            ->assertSessionHasErrors('plat_kendaraan');
    }

    public function test_vehicle_used_by_service_request_cannot_be_deleted(): void
    {
        $vehicleId = DB::table('vehicles')->insertGetId([
            'plat_kendaraan' => 'B1234CD',
            'nomor_body' => 'BODY123',
            'merek_kendaraan' => 'Toyota',
            'owner_kendaraan' => 'Operasional',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_vehicle');

        Schema::create('service_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_vehicle');
        });
        DB::table('service_requests')->insert(['id_vehicle' => $vehicleId]);

        $this->delete(route('vehicles.destroy', $vehicleId))
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('vehicles', ['id_vehicle' => $vehicleId]);
    }

    public function test_only_admin_can_access_vehicle_management(): void
    {
        $accountingId = DB::table('users')->insertGetId([
            'username' => 'accounting',
            'password' => Hash::make('accounting-secret'),
            'role' => 'accounting',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        $this->actingAs(User::query()->findOrFail($accountingId))
            ->get(route('vehicles.index'))
            ->assertForbidden();
    }
}
