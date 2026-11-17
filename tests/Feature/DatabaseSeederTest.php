<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['items', 'mechanics', 'vehicles', 'users'] as $table) {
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

        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id('id_vehicle');
            $table->string('plat_kendaraan', 11)->unique();
            $table->string('nomor_body', 11)->unique();
            $table->string('merek_kendaraan');
            $table->string('owner_kendaraan');
            $table->timestamps();
        });

        Schema::create('mechanics', function (Blueprint $table): void {
            $table->id('id_mechanic');
            $table->string('mechanic_name')->unique();
            $table->string('mechanic_nik', 16)->nullable()->unique();
            $table->timestamps();
        });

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
    }

    public function test_database_seeder_creates_expected_idempotent_sample_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'accounting', 'it_support'] as $role) {
            $this->assertSame(1, DB::table('users')->where('role', $role)->count());
        }

        $this->assertSame(3, DB::table('users')->count());
        $this->assertSame(5, DB::table('vehicles')->count());
        $this->assertSame(5, DB::table('mechanics')->count());
        $this->assertSame(5, DB::table('items')->count());
        $this->assertDatabaseHas('users', [
            'username' => 'admin',
            'role' => 'admin',
        ]);
    }
}
