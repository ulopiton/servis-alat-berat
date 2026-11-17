<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('work_orders', function (Blueprint $table): void {
            $table->string('wo_number', 20)->primary();
            $table->string('request_number', 20)->unique();
            $table->string('status', 20)->default('in_progress');
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id('id_sm');
            $table->string('wo_number', 20)->nullable();
            $table->string('code_item', 20);
            $table->string('serial_number', 30)->nullable();
            $table->string('tipe');
            $table->integer('qty');
            $table->timestamp('created_at')->useCurrent();
        });

        DB::table('work_orders')->insert([
            ['wo_number' => 'WO-001', 'request_number' => 'SR-001'],
            ['wo_number' => 'WO-002', 'request_number' => 'SR-002'],
        ]);
    }

    public function test_item_can_be_created_updated_listed_and_deleted(): void
    {
        $this->post(route('items.store'), [
            'code_item' => 'SP-001',
            'nama_item' => 'Filter oli',
            'kategori_item' => 'Filter',
            'satuan_item' => 'pcs',
        ])->assertRedirect(route('items.index'));

        $this->assertDatabaseHas('items', [
            'code_item' => 'SP-001',
            'nama_item' => 'Filter oli',
            'stock' => 0,
            'reserved_stock' => 0,
            'is_serialized' => 0,
        ]);

        $this->get(route('items.index'))->assertOk()
            ->assertSee('Filter oli')
            ->assertSee('SP-001')
            ->assertSee('Filter')
            ->assertSee('Tambah suku cadang')
            ->assertSee('data-modal-reset-form="item-create-modal"', false)
            ->assertSee('data-modal-backdrop="static"', false);
        $this->get(route('stock'))->assertOk()
            ->assertDontSee('Total stok fisik')
            ->assertDontSee('Tambah suku cadang')
            ->assertSee('Catat stok masuk')
            ->assertSee('Catat stok keluar')
            ->assertSee('Catat pengembalian')
            ->assertSee('data-movement-count="in">0</span>', false)
            ->assertSee('data-movement-count="out">0</span>', false)
            ->assertSee('data-movement-count="returned">0</span>', false)
            ->assertSee('data-movement-type-trigger="in"', false)
            ->assertSee('data-movement-type-trigger="out"', false)
            ->assertSee('data-movement-type-trigger="returned"', false)
            ->assertSee('data-modal-backdrop="static"', false);

        $this->get(route('items.edit', 'SP-001'))->assertOk()->assertSee('Edit suku cadang');

        $this->put(route('items.update', 'SP-001'), [
            'nama_item' => 'Filter udara',
            'kategori_item' => 'Mesin',
            'satuan_item' => 'unit',
        ])->assertRedirect(route('items.index'));
        $this->assertDatabaseHas('items', [
            'code_item' => 'SP-001',
            'nama_item' => 'Filter udara',
            'kategori_item' => 'Mesin',
        ]);

        $this->delete(route('items.destroy', 'SP-001'))->assertRedirect(route('items.index'));
        $this->assertDatabaseMissing('items', ['code_item' => 'SP-001']);
    }

    public function test_serial_item_creation_registers_units_and_stock_in_movements_atomically(): void
    {
        $this->post(route('items.store'), [
            'code_item' => 'SP-SER',
            'nama_item' => 'Pompa hidrolik',
            'kategori_item' => 'Hidrolik',
            'satuan_item' => 'unit',
            'is_serialized' => '1',
            'serials' => [
                ['serial_number' => 'SERIAL-101', 'tahun_produksi' => now()->year],
                ['serial_number' => 'SERIAL-102', 'tahun_produksi' => now()->year - 1],
            ],
        ])->assertRedirect(route('items.index'));

        $this->assertDatabaseHas('items', ['code_item' => 'SP-SER', 'stock' => 2, 'is_serialized' => 1]);
        $this->assertDatabaseHas('item_units', [
            'serial_number' => 'SERIAL-101',
            'code_item' => 'SP-SER',
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('item_units', [
            'serial_number' => 'SERIAL-102',
            'code_item' => 'SP-SER',
            'tahun_produksi' => now()->year - 1,
        ]);
        $this->assertSame(2, DB::table('stock_movements')
            ->where('code_item', 'SP-SER')
            ->where('tipe', 'in')
            ->whereNull('wo_number')
            ->count());
    }

    public function test_item_fields_are_validated_and_referenced_items_cannot_be_deleted(): void
    {
        $this->from(route('items.index'))->post(route('items.store'), [
            'code_item' => '',
            'nama_item' => '',
            'kategori_item' => '',
            'satuan_item' => '',
        ])->assertRedirect(route('items.index'))
            ->assertSessionHasErrorsIn('item', ['code_item', 'nama_item', 'kategori_item', 'satuan_item']);

        $this->createItem();
        DB::table('stock_movements')->insert([
            'wo_number' => null,
            'code_item' => 'SP-001',
            'tipe' => 'in',
            'qty' => 1,
            'created_at' => now(),
        ]);

        $this->delete(route('items.destroy', 'SP-001'))
            ->assertRedirect(route('items.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001']);
    }

    public function test_stock_in_out_return_and_movement_crud_are_atomic(): void
    {
        $this->createItem();

        $this->post(route('stock-movements.store'), [
            'code_item' => 'SP-001',
            'tipe' => 'in',
            'qty' => 10,
        ])->assertRedirect(route('stock'));
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 10]);
        $this->assertDatabaseHas('stock_movements', ['code_item' => 'SP-001', 'wo_number' => null]);

        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'out',
            'qty' => 11,
        ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'qty');
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 10]);

        $this->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'out',
            'qty' => 4,
        ])->assertRedirect(route('stock'));

        $outMovement = DB::table('stock_movements')->where('tipe', 'out')->first();
        $this->assertNotNull($outMovement);

        $this->put(route('stock-movements.update', $outMovement->id_sm), [
            'wo_number' => 'WO-002',
            'tipe' => 'out',
            'qty' => 3,
        ])->assertRedirect(route('stock-movements.index'));
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 7]);
        $this->assertDatabaseHas('stock_movements', [
            'id_sm' => $outMovement->id_sm,
            'wo_number' => 'WO-002',
            'qty' => 3,
        ]);

        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'wo_number' => 'WO-002',
            'code_item' => 'SP-001',
            'tipe' => 'returned',
            'qty' => 2,
        ])->assertRedirect(route('stock'));
        $returnedMovement = DB::table('stock_movements')->where('tipe', 'returned')->first();
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 9]);

        $this->get(route('stock-movements.index'))->assertOk()
            ->assertSee('Dikembalikan')
            ->assertSee('data-movement-count="in">10</span>', false)
            ->assertSee('data-movement-count="out">3</span>', false)
            ->assertSee('data-movement-count="returned">2</span>', false);

        $this->delete(route('stock-movements.destroy', $returnedMovement->id_sm))
            ->assertRedirect(route('stock-movements.index'));
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 7]);
        $this->assertDatabaseMissing('stock_movements', ['id_sm' => $returnedMovement->id_sm]);
        $this->get(route('stock'))->assertOk()->assertSee('data-movement-count="returned">0</span>', false);
    }

    public function test_work_order_is_optional_only_for_stock_in(): void
    {
        $this->createItem();

        $this->post(route('stock-movements.store'), [
            'code_item' => 'SP-001',
            'tipe' => 'in',
            'qty' => 5,
        ])->assertRedirect(route('stock'));

        $movement = DB::table('stock_movements')->first();
        $this->assertNotNull($movement);
        $this->assertNull($movement->wo_number);
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 5]);
        $this->get(route('stock'))->assertOk()->assertSee('Tidak ada');
        $this->get(route('stock-movements.index'))->assertOk()->assertSee('Tidak ada');

        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'code_item' => 'SP-001',
            'tipe' => 'out',
            'qty' => 1,
        ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'wo_number');

        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'code_item' => 'SP-001',
            'tipe' => 'returned',
            'qty' => 1,
        ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'wo_number');

        $this->put(route('stock-movements.update', $movement->id_sm), [
            'code_item' => 'SP-001',
            'tipe' => 'in',
            'qty' => 6,
        ])->assertRedirect(route('stock-movements.index'));

        $this->assertDatabaseHas('stock_movements', [
            'id_sm' => $movement->id_sm,
            'wo_number' => null,
            'qty' => 6,
        ]);
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 6]);
    }

    public function test_serial_movements_manage_units_and_require_valid_unit_status(): void
    {
        $this->createItem(serialized: true);

        $this->post(route('items.units.store', 'SP-001'), [
            'serials' => [
                ['serial_number' => 'SERIAL-001', 'tahun_produksi' => now()->year],
            ],
        ])->assertRedirect(route('items.edit', 'SP-001'));

        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'code_item' => 'SP-001',
            'tipe' => 'in',
            'qty' => 1,
        ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'tipe');

        $this->assertDatabaseHas('item_units', [
            'serial_number' => 'SERIAL-001',
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'code_item' => 'SP-001',
            'serial_number' => 'SERIAL-001',
            'tipe' => 'in',
            'wo_number' => null,
        ]);
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 1]);

        $this->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'out',
            'qty' => 1,
        ])->assertRedirect(route('stock'));
        $this->assertDatabaseHas('item_units', ['serial_number' => 'SERIAL-001', 'status' => 'used']);
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 0]);
        $this->assertDatabaseHas('stock_movements', [
            'code_item' => 'SP-001',
            'serial_number' => 'SERIAL-001',
            'tipe' => 'out',
            'wo_number' => 'WO-001',
        ]);

        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'wo_number' => 'WO-002',
            'code_item' => 'SP-001',
            'tipe' => 'returned',
            'qty' => 1,
        ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'qty');
        $this->assertDatabaseHas('item_units', ['serial_number' => 'SERIAL-001', 'status' => 'used']);

        $this->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'returned',
            'qty' => 1,
        ])->assertRedirect(route('stock'));
        $this->assertDatabaseHas('item_units', ['serial_number' => 'SERIAL-001', 'status' => 'available']);
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 1]);
    }

    public function test_serial_movement_can_consume_multiple_units_without_entering_serials(): void
    {
        $this->createItem(serialized: true);
        $this->post(route('items.units.store', 'SP-001'), [
            'serials' => [
                ['serial_number' => 'SERIAL-201', 'tahun_produksi' => now()->year],
                ['serial_number' => 'SERIAL-202', 'tahun_produksi' => now()->year],
            ],
        ])->assertRedirect(route('items.edit', 'SP-001'));

        $this->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'out',
            'qty' => 2,
        ])->assertRedirect(route('stock'));

        $this->assertSame(2, DB::table('stock_movements')->where('wo_number', 'WO-001')->where('tipe', 'out')->count());
        $this->assertSame(2, DB::table('item_units')->where('code_item', 'SP-001')->where('status', 'used')->count());

        $this->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'returned',
            'qty' => 2,
        ])->assertRedirect(route('stock'));

        $this->assertSame(2, DB::table('stock_movements')->where('wo_number', 'WO-001')->where('tipe', 'returned')->count());
        $this->assertSame(2, DB::table('item_units')->where('code_item', 'SP-001')->where('status', 'available')->count());
    }

    public function test_serial_receipt_can_be_removed_and_reserved_stock_cannot_be_issued(): void
    {
        $this->createItem(serialized: true);

        $this->post(route('items.units.store', 'SP-001'), [
            'serials' => [
                ['serial_number' => 'SERIAL-002', 'tahun_produksi' => now()->year],
            ],
        ])->assertRedirect(route('items.edit', 'SP-001'));
        $movement = DB::table('stock_movements')->first();

        $this->delete(route('stock-movements.destroy', $movement->id_sm))
            ->assertRedirect(route('stock-movements.index'));
        $this->assertDatabaseMissing('item_units', ['serial_number' => 'SERIAL-002']);
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 0]);

        DB::table('items')->where('code_item', 'SP-001')->update([
            'is_serialized' => false,
            'stock' => 2,
            'reserved_stock' => 2,
        ]);
        $this->from(route('stock'))->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'out',
            'qty' => 1,
        ])->assertRedirect(route('stock'))
            ->assertSessionHasErrorsIn('movement', 'qty');
        $this->assertDatabaseHas('items', ['code_item' => 'SP-001', 'stock' => 2]);
    }

    public function test_accounting_can_view_stock_movements_but_cannot_change_them(): void
    {
        $this->createItem();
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
            ->get(route('stock'))
            ->assertOk()
            ->assertSee('Belum ada riwayat pergerakan stok.')
            ->assertDontSee('Tambah suku cadang');

        $this->get(route('items.index'))->assertForbidden();

        $this->post(route('stock-movements.store'), [
            'wo_number' => 'WO-001',
            'code_item' => 'SP-001',
            'tipe' => 'in',
            'qty' => 5,
        ])->assertForbidden();
    }

    private function createItem(bool $serialized = false): void
    {
        DB::table('items')->insert([
            'code_item' => 'SP-001',
            'nama_item' => 'Filter oli',
            'kategori_item' => 'Filter',
            'satuan_item' => 'pcs',
            'is_serialized' => $serialized,
            'stock' => 0,
            'reserved_stock' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
