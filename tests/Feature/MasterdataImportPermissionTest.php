<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterdataImportPermissionTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string, array<string, mixed>}>
     */
    public static function entities(): array
    {
        return [
            'sopir' => ['drivers', 'Tambah driver', ['nama_driver' => 'Budi']],
            'mekanik' => ['mechanics', 'Tambah mekanik', ['mechanic_name' => 'Eko']],
            'kendaraan' => ['vehicles', 'Tambah kendaraan', ['plat_kendaraan' => 'BE 1 A', 'nomor_body' => 'BD-1', 'merek_kendaraan' => 'Hino', 'nama_driver' => '']],
            'suku cadang' => ['items', 'Tambah suku cadang', ['nama_item' => 'Oli', 'kategori_item' => 'Oli', 'satuan_item' => 'liter', 'is_serialized' => false, 'serial_number' => '', 'tahun_produksi' => '']],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    #[DataProvider('entities')]
    public function test_admin_with_create_but_without_import_gets_403(string $entity, string $createLabel, array $row): void
    {
        $admin = $this->userWithRole('admin');
        $this->assertTrue($admin->can("{$entity}.create"));

        $this->actingAs($admin);
        $this->postJson("/api/masterdata/{$entity}/import", ['columns' => array_keys($row), 'rows' => [$row]])->assertForbidden();
        $this->get("/api/masterdata/{$entity}/template")->assertForbidden();
        $this->get("/{$entity}")->assertOk()->assertSee($createLabel)->assertDontSee('Import Excel');

        $this->assertDatabaseEmpty($entity);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    #[DataProvider('entities')]
    public function test_role_with_import_but_without_create_can_import(string $entity, string $createLabel, array $row): void
    {
        $admin = $this->userWithRole('admin', ["{$entity}.import"]);
        Role::findByName('admin', 'web')->revokePermissionTo("{$entity}.create");

        $this->actingAs($admin->fresh());
        $this->get("/{$entity}")->assertOk()->assertSee('Import Excel')->assertDontSee($createLabel);
        $this->get("/api/masterdata/{$entity}/template")->assertOk();
        $this->postJson("/api/masterdata/{$entity}/import", ['columns' => array_keys($row), 'rows' => [$row]])->assertOk();

        $this->assertDatabaseCount($entity, 1);
    }

    public function test_import_permission_of_one_entity_does_not_open_another_entity(): void
    {
        $this->actingAs($this->userWithRole('admin', ['drivers.import']));

        $this->postJson('/api/masterdata/mechanics/import', ['columns' => ['mechanic_name'], 'rows' => [['mechanic_name' => 'Eko']]])->assertForbidden();
        $this->get('/api/masterdata/mechanics/template')->assertForbidden();
    }

    public function test_seeder_grants_import_to_super_admin_only(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        foreach (['drivers', 'mechanics', 'vehicles', 'items'] as $entity) {
            $this->assertTrue($superAdmin->can("{$entity}.import"));
            $this->assertFalse(Role::findByName('admin', 'web')->hasPermissionTo("{$entity}.import"));
            $this->assertFalse(Role::findByName('accounting', 'web')->hasPermissionTo("{$entity}.import"));
        }
    }
}
