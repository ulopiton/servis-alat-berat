<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkOrderCrudTest extends TestCase
{
    protected int $adminId;

    protected int $mechanicId;

    protected int $otherMechanicId;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach ([
            'stock_movements',
            'work_orders',
            'service_request_items',
            'service_requests',
            'items',
            'item_units',
            'mechanics',
            'vehicles',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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

        $this->adminId = DB::table('users')->insertGetId([
            'username' => 'admin',
            'password' => Hash::make('admin-secret'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');
        $this->actingAs(User::query()->findOrFail($this->adminId));

        Schema::create('mechanics', function (Blueprint $table): void {
            $table->id('id_mechanic');
            $table->string('mechanic_name');
            $table->timestamps();
        });
        $this->mechanicId = DB::table('mechanics')->insertGetId([
            'mechanic_name' => 'Budi Mekanik',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_mechanic');
        $this->otherMechanicId = DB::table('mechanics')->insertGetId([
            'mechanic_name' => 'Andi Mekanik',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_mechanic');

        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id('id_vehicle');
            $table->string('plat_kendaraan');
            $table->string('merek_kendaraan');
        });
        DB::table('vehicles')->insert([
            'id_vehicle' => 1,
            'plat_kendaraan' => 'B 1234 CD',
            'merek_kendaraan' => 'Toyota Hilux',
        ]);

        Schema::create('items', function (Blueprint $table): void {
            $table->string('code_item', 20)->primary();
            $table->string('nama_item');
            $table->string('kategori_item');
            $table->string('satuan_item');
            $table->boolean('is_serialized')->default(false);
            $table->integer('stock');
            $table->integer('reserved_stock')->default(0);
            $table->timestamps();
        });
        Schema::create('item_units', function (Blueprint $table): void {
            $table->string('serial_number', 30)->primary();
            $table->string('code_item', 20);
            $table->integer('tahun_produksi');
            $table->string('status')->default('available');
            $table->timestamps();
        });
        Schema::create('service_requests', function (Blueprint $table): void {
            $table->string('request_number', 20)->primary();
            $table->unsignedBigInteger('id_vehicle');
            $table->string('department');
            $table->string('complaint');
            $table->integer('last_km');
            $table->string('servis_request_status');
            $table->string('servis_status');
            $table->text('note');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        Schema::create('service_request_items', function (Blueprint $table): void {
            $table->id('id_sri');
            $table->string('request_number', 20);
            $table->string('item_code', 20);
            $table->string('serial_number', 30)->nullable();
            $table->integer('jumlah_request');
            $table->integer('jumlah_pakai')->default(0);
            $table->integer('jumlah_kembali')->default(0);
        });
        Schema::create('work_orders', function (Blueprint $table): void {
            $table->string('wo_number', 20)->primary();
            $table->unsignedBigInteger('mechanic_name');
            $table->string('request_number', 20)->unique();
            $table->unsignedBigInteger('completed_by');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreign('completed_by', 'fk_wo_complete')
                ->references('id_mechanic')
                ->on('mechanics')
                ->onDelete('no action');
        });
        $migration = require base_path('database/migrations/2026_11_13_093300_add_lifecycle_to_work_orders_table.php');
        $migration->up();
        DB::table('work_orders')->insert([
            'wo_number' => 'WO-LEGACY',
            'mechanic_name' => $this->mechanicId,
            'request_number' => 'SR-LEGACY',
            'completed_by' => $this->otherMechanicId,
        ]);
        $completerMigration = require base_path('database/migrations/2026_11_13_101500_change_work_order_completer_to_admin.php');
        $completerMigration->up();
        $this->assertDatabaseHas('work_orders', [
            'wo_number' => 'WO-LEGACY',
            'completed_by' => null,
            'completed_by_mechanic_id' => $this->otherMechanicId,
        ]);
        DB::table('work_orders')->where('wo_number', 'WO-LEGACY')->delete();

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id('id_sm');
            $table->string('wo_number', 20)->nullable();
            $table->string('code_item', 20);
            $table->string('serial_number', 30)->nullable();
            $table->string('tipe');
            $table->integer('qty');
            $table->timestamp('created_at')->useCurrent();
        });

        DB::table('service_requests')->insert([
            'request_number' => 'SR-0001',
            'id_vehicle' => 1,
            'department' => 'Operasional',
            'complaint' => 'Servis berkala',
            'last_km' => 12000,
            'servis_request_status' => 'diterima',
            'servis_status' => 'proses',
            'note' => '',
            'created_by' => $this->adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

    }

    public function test_admin_can_create_search_and_list_work_orders_in_a_static_modal(): void
    {
        $this->createItem(5);
        $this->addRequestItem(2);

        $this->post(route('work_orders.store'), $this->workOrderInput())
            ->assertRedirect(route('work_orders.index'))
            ->assertSessionHas('success');

        $workOrder = DB::table('work_orders')->first();
        $this->assertNotNull($workOrder);
        $this->assertSame('in_progress', $workOrder->status);

        $this->get(route('work_orders.index'))
            ->assertOk()
            ->assertSee($workOrder->wo_number)
            ->assertSee('Buat Work Order')
            ->assertSee('data-modal-backdrop="static"', false)
            ->assertSee('data-bs-keyboard="false"', false)
            ->assertSee('data-work-order-edit', false);
        $this->assertDatabaseHas('work_orders', [
            'wo_number' => $workOrder->wo_number,
            'completed_by' => null,
        ]);

        DB::table('service_requests')->insert([
            'request_number' => 'SR-0002',
            'id_vehicle' => 1,
            'department' => 'Operasional',
            'complaint' => 'Perbaikan hidrolik',
            'last_km' => 12000,
            'servis_request_status' => 'diterima',
            'servis_status' => 'proses',
            'note' => '',
            'created_by' => $this->adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $indexResponse = $this->get(route('work_orders.index'));
        $indexResponse->assertOk()
            ->assertSee('data-work-order-create', false);
        $this->assertDoesNotMatchRegularExpression(
            '/<button(?=[^>]*data-work-order-create)(?=[^>]*\sdisabled(?:\s|>))[^>]*>/s',
            $indexResponse->getContent(),
        );

        $this->post(route('work_orders.store'), $this->workOrderInput([
            'request_number' => 'SR-0002',
            'mechanic_name' => $this->otherMechanicId,
        ]))->assertRedirect(route('work_orders.index'));
        $this->assertSame(2, DB::table('work_orders')->count());
        $this->assertDatabaseHas('work_orders', [
            'request_number' => 'SR-0002',
            'mechanic_name' => $this->otherMechanicId,
        ]);
        $emptyRequestResponse = $this->get(route('work_orders.index'))
            ->assertOk()
            ->assertSee('Tidak ada pengajuan disetujui yang belum memiliki work order.');
        $this->assertDoesNotMatchRegularExpression(
            '/<button(?=[^>]*data-work-order-create)(?=[^>]*\sdisabled(?:\s|>))[^>]*>/s',
            $emptyRequestResponse->getContent(),
        );

        $this->get(route('work_orders.index', ['search' => 'SR-0001']))
            ->assertOk()
            ->assertSee($workOrder->wo_number);

        $this->actingAs($this->createUser('accounting', 'accounting'))
            ->get(route('work_orders.index'))
            ->assertForbidden();
    }

    public function test_completing_a_work_order_deducts_stock_once_and_locks_it(): void
    {
        $this->createItem(5);
        $this->addRequestItem(2);
        $this->post(route('work_orders.store'), $this->workOrderInput());
        $workOrder = DB::table('work_orders')->first();

        $this->put(route('work_orders.update', $workOrder->wo_number), $this->updateInput($workOrder->wo_number, [
            'status' => 'completed',
        ]))->assertRedirect(route('work_orders.index'));

        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 3]);
        $this->assertDatabaseHas('service_request_items', [
            'request_number' => 'SR-0001',
            'jumlah_pakai' => 2,
        ]);
        $this->assertDatabaseHas('service_requests', [
            'request_number' => 'SR-0001',
            'servis_status' => 'selesai',
        ]);
        $this->assertDatabaseHas('work_orders', [
            'wo_number' => $workOrder->wo_number,
            'status' => 'completed',
            'completed_by' => $this->adminId,
        ]);
        $this->get(route('work_orders.index'))
            ->assertOk()
            ->assertSee('Admin penyelesaian: admin');
        $this->assertSame(1, DB::table('stock_movements')
            ->where('wo_number', $workOrder->wo_number)
            ->where('tipe', 'out')
            ->count());

        $this->put(route('work_orders.update', $workOrder->wo_number), $this->updateInput($workOrder->wo_number, [
            'status' => 'completed',
        ]))->assertRedirect(route('work_orders.index'));

        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 3]);
        $this->assertSame(1, DB::table('stock_movements')
            ->where('wo_number', $workOrder->wo_number)
            ->where('tipe', 'out')
            ->count());

        $this->from(route('stock'))
            ->post(route('stock-movements.store'), [
                'wo_number' => $workOrder->wo_number,
                'code_item' => 'SP-001',
                'tipe' => 'out',
                'qty' => 1,
            ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'wo_number');
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 3]);

        $this->from(route('work_orders.index'))
            ->put(route('work_orders.update', $workOrder->wo_number), $this->updateInput($workOrder->wo_number, [
                'status' => 'in_progress',
            ]))->assertRedirect(route('work_orders.index'))
            ->assertSessionHasErrors('status');
        $this->from(route('work_orders.index'))
            ->delete(route('work_orders.destroy', $workOrder->wo_number))
            ->assertRedirect(route('work_orders.index'))
            ->assertSessionHasErrors('work_order');

        $movement = DB::table('stock_movements')->where('wo_number', $workOrder->wo_number)->first();
        $this->from(route('stock-movements.index'))
            ->delete(route('stock-movements.destroy', $movement->id_sm))
            ->assertRedirect(route('stock-movements.index'))
            ->assertSessionHasErrorsIn('movement', 'movement');
    }

    public function test_insufficient_stock_rolls_back_completion_and_reopens_the_modal_with_an_error(): void
    {
        $this->createItem(1);
        $this->addRequestItem(2);
        $this->post(route('work_orders.store'), $this->workOrderInput());
        $workOrder = DB::table('work_orders')->first();

        $response = $this->followingRedirects()
            ->from(route('work_orders.index'))
            ->put(route('work_orders.update', $workOrder->wo_number), $this->updateInput($workOrder->wo_number, [
                'status' => 'completed',
            ]))->assertOk()
            ->assertSee('Stok Filter oli tidak cukup')
            ->assertSee('data-auto-open="true"', false);

        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 1]);
        $this->assertDatabaseHas('work_orders', [
            'wo_number' => $workOrder->wo_number,
            'status' => 'in_progress',
            'stock_deducted_at' => null,
        ]);
        $this->assertDatabaseHas('service_requests', [
            'request_number' => 'SR-0001',
            'servis_status' => 'proses',
        ]);
        $this->assertSame(0, DB::table('stock_movements')->where('wo_number', $workOrder->wo_number)->count());
    }

    public function test_completion_batches_serial_unit_updates_and_movements(): void
    {
        DB::table('items')->insert([
            'code_item' => 'SP-SER',
            'nama_item' => 'Pompa hidrolik',
            'kategori_item' => 'Hidrolik',
            'satuan_item' => 'unit',
            'is_serialized' => true,
            'stock' => 2,
            'reserved_stock' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('item_units')->insert([
            [
                'serial_number' => 'SERIAL-001',
                'code_item' => 'SP-SER',
                'tahun_produksi' => now()->year,
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'serial_number' => 'SERIAL-002',
                'code_item' => 'SP-SER',
                'tahun_produksi' => now()->year,
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('service_request_items')->insert([
            'request_number' => 'SR-0001',
            'item_code' => 'SP-SER',
            'jumlah_request' => 2,
            'jumlah_pakai' => 0,
            'jumlah_kembali' => 0,
        ]);
        $this->post(route('work_orders.store'), $this->workOrderInput());
        $workOrder = DB::table('work_orders')->first();

        $this->put(route('work_orders.update', $workOrder->wo_number), $this->updateInput($workOrder->wo_number, [
            'status' => 'completed',
        ]))->assertRedirect(route('work_orders.index'));

        $this->assertDatabaseHas('items', ['code_item' => 'SP-SER', 'stock' => 0]);
        $this->assertSame(2, DB::table('item_units')->where('code_item', 'SP-SER')->where('status', 'used')->count());
        $this->assertSame(2, DB::table('stock_movements')
            ->where('wo_number', $workOrder->wo_number)
            ->where('code_item', 'SP-SER')
            ->where('tipe', 'out')
            ->count());
    }

    public function test_only_approved_requests_without_an_existing_work_order_can_be_selected(): void
    {
        DB::table('service_requests')->insert([
            'request_number' => 'SR-0002',
            'id_vehicle' => 1,
            'department' => 'Operasional',
            'complaint' => 'Pengajuan draft',
            'last_km' => 12000,
            'servis_request_status' => 'draft',
            'servis_status' => 'proses',
            'note' => '',
            'created_by' => $this->adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from(route('work_orders.index'))
            ->post(route('work_orders.store'), $this->workOrderInput([
                'request_number' => 'SR-0002',
            ]))->assertRedirect(route('work_orders.index'))
            ->assertSessionHasErrors('request_number');

        $this->assertDatabaseMissing('work_orders', ['request_number' => 'SR-0002']);
    }

    private function createItem(int $stock): void
    {
        DB::table('items')->insert([
            'code_item' => 'SP-001',
            'nama_item' => 'Filter oli',
            'kategori_item' => 'Filter',
            'satuan_item' => 'pcs',
            'is_serialized' => false,
            'stock' => $stock,
            'reserved_stock' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function addRequestItem(int $quantity): void
    {
        DB::table('service_request_items')->insert([
            'request_number' => 'SR-0001',
            'item_code' => 'SP-001',
            'jumlah_request' => $quantity,
            'jumlah_pakai' => 0,
            'jumlah_kembali' => 0,
        ]);
    }

    private function workOrderInput(array $overrides = []): array
    {
        return array_merge([
            'request_number' => 'SR-0001',
            'mechanic_name' => $this->mechanicId,
            'started_at' => null,
            'status' => 'in_progress',
        ], $overrides);
    }

    private function updateInput(string $workOrderNumber, array $overrides = []): array
    {
        return array_merge([
            'mechanic_name' => $this->mechanicId,
            'started_at' => null,
            'status' => 'in_progress',
            'work_order_form' => '1',
            'editing_wo_number' => $workOrderNumber,
        ], $overrides);
    }

    private function createUser(string $username, string $role): User
    {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'password' => Hash::make($username.'-secret'),
            'role' => $role,
            'created_by' => $this->adminId,
            'updated_by' => $this->adminId,
            'posted_by' => $this->adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        return User::query()->findOrFail($userId);
    }
}
