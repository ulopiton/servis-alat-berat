<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MasterdataCodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string, string, string, string}>
     */
    public static function entities(): array
    {
        return [
            'sopir' => ['drivers', 'id_driver', 'nama_driver', 'kode_driver', 'SPR-'],
            'mekanik' => ['mechanics', 'id_mechanic', 'mechanic_name', 'mechanic_code', 'MEC-'],
        ];
    }

    #[DataProvider('entities')]
    public function test_manual_create_assigns_sequential_codes_and_ignores_a_submitted_code(string $table, string $id, string $name, string $code, string $prefix): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        $this->post("/{$table}", [$name => 'Budi', 'is_active' => 1, $code => "{$prefix}500"])->assertSessionHasNoErrors();
        $this->post("/{$table}", [$name => 'Andi', 'is_active' => 1])->assertSessionHasNoErrors();

        $this->assertSame(['Budi' => "{$prefix}001", 'Andi' => "{$prefix}002"], DB::table($table)->orderBy($id)->pluck($code, $name)->all());
    }

    #[DataProvider('entities')]
    public function test_import_continues_from_the_highest_code_in_row_order_and_activates_rows(string $table, string $id, string $name, string $code, string $prefix): void
    {
        DB::table($table)->insert([$name => 'Lama', $code => "{$prefix}041", 'is_active' => true]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->postJson("/api/masterdata/{$table}/import", [
                'columns' => [$name],
                'rows' => [[$name => 'Zaki', 'is_active' => false, $code => "{$prefix}900"], [$name => 'Andi'], [$name => 'Maman']],
            ])
            ->assertOk()
            ->assertJson(['imported' => 3]);

        $this->assertSame(
            ['Lama' => "{$prefix}041", 'Zaki' => "{$prefix}042", 'Andi' => "{$prefix}043", 'Maman' => "{$prefix}044"],
            DB::table($table)->orderBy($id)->pluck($code, $name)->all(),
        );
        $this->assertSame(4, DB::table($table)->where('is_active', true)->count());
    }

    #[DataProvider('entities')]
    public function test_edit_does_not_change_the_code(string $table, string $id, string $name, string $code, string $prefix): void
    {
        $recordId = DB::table($table)->insertGetId([$name => 'Budi', $code => "{$prefix}007"], $id);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put("/{$table}/{$recordId}", [$name => 'Budi Baru', 'is_active' => 1, $code => "{$prefix}123"])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas($table, [$id => $recordId, $name => 'Budi Baru', $code => "{$prefix}007"]);
    }

    #[DataProvider('entities')]
    public function test_create_and_import_are_rejected_with_a_clear_message_after_999(string $table, string $id, string $name, string $code, string $prefix): void
    {
        DB::table($table)->insert([$name => 'Terakhir', $code => "{$prefix}999"]);
        $this->actingAs($this->userWithRole('super_admin'));

        $this->from("/{$table}")->followingRedirects()->post("/{$table}", [$name => 'Budi', 'is_active' => 1])
            ->assertSee("sudah mencapai batas {$prefix}999");
        $this->postJson("/api/masterdata/{$table}/import", ['columns' => [$name], 'rows' => [[$name => 'Budi']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$code => "sudah mencapai batas {$prefix}999"]);

        $this->assertDatabaseCount($table, 1);
    }

    public function test_import_larger_than_the_remaining_codes_saves_nothing(): void
    {
        DB::table('drivers')->insert(['nama_driver' => 'Lama', 'kode_driver' => 'SPR-998']);

        $this->actingAs($this->userWithRole('super_admin'))
            ->postJson('/api/masterdata/drivers/import', ['columns' => ['nama_driver'], 'rows' => [['nama_driver' => 'Andi'], ['nama_driver' => 'Budi']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode_driver' => 'hanya tersisa 1 nomor']);

        $this->assertDatabaseCount('drivers', 1);
    }

    #[DataProvider('entities')]
    public function test_database_rejects_a_duplicate_or_missing_code(string $table, string $id, string $name, string $code, string $prefix): void
    {
        DB::table($table)->insert([$name => 'Andi', $code => "{$prefix}001"]);

        foreach (["{$prefix}001", null] as $invalidCode) {
            try {
                DB::table($table)->insert([$name => 'Budi', $code => $invalidCode]);
                $this->fail('Kode ganda atau kosong seharusnya ditolak.');
            } catch (QueryException) {
                $this->assertDatabaseCount($table, 1);
            }
        }
    }

    #[DataProvider('entities')]
    public function test_code_lock_is_released_after_success_and_failure(string $table, string $id, string $name, string $code, string $prefix): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        $this->post("/{$table}", [$name => 'Budi', 'is_active' => 1]);
        $this->assertTrue(Cache::lock("masterdata-code:{$table}", 1)->get(fn (): bool => true));

        DB::table($table)->update([$code => "{$prefix}999"]);
        $this->post("/{$table}", [$name => 'Andi', 'is_active' => 1]);
        $this->assertTrue(Cache::lock("masterdata-code:{$table}", 1)->get(fn (): bool => true));
    }

    #[DataProvider('entities')]
    public function test_index_shows_and_searches_by_code(string $table, string $id, string $name, string $code, string $prefix): void
    {
        DB::table($table)->insert([
            [$name => 'Budi', $code => "{$prefix}001"],
            [$name => 'Andi', $code => "{$prefix}002"],
        ]);

        $response = $this->actingAs($this->userWithRole('super_admin'))->get("/{$table}?search={$prefix}002")
            ->assertOk()
            ->assertSee(["{$prefix}002", 'Andi', 'Kode dibuat otomatis'])
            ->assertDontSee('Budi<', false)
            ->assertDontSee("{$prefix}001")
            ->assertDontSee('NIK');

        // The create form must not inherit the last record of the table loop.
        $this->assertSame(1, substr_count($response->getContent(), 'Kode dibuat otomatis'));
        $response->assertDontSee("name=\"{$code}\"", false);
    }

    #[DataProvider('entities')]
    public function test_template_and_import_dialog_only_contain_the_name_column(string $table, string $id, string $name, string $code, string $prefix): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        $path = tempnam(sys_get_temp_dir(), 'template');
        file_put_contents($path, $this->get("/api/masterdata/{$table}/template")->assertOk()->streamedContent());
        $sheet = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet();
        unlink($path);

        $this->assertSame('A', $sheet->getHighestDataColumn());
        $this->assertSame('Nama', $sheet->getCell('A4')->getValue());
        $this->assertSame([], $sheet->getMergeCells());

        preg_match('/data-columns="([^"]*)"/', $this->get("/{$table}")->getContent(), $matches);
        $this->assertSame([$name], array_column(json_decode(html_entity_decode($matches[1]), true), 'key'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function categories(): array
    {
        return [
            'konsonan' => ['Mesin', 'SC-MSN-0001'],
            'lebih dari tiga konsonan' => ['Filter', 'SC-FLT-0001'],
            'konsonan kurang' => ['Oli', 'SC-OLI-0001'],
            'spasi dan tanda baca' => ['  sistem-rem ', 'SC-SST-0001'],
            'dua huruf' => ['AC', 'SC-AC-0001'],
            'tanpa huruf' => ['123', 'SC-UMM-0001'],
        ];
    }

    #[DataProvider('categories')]
    public function test_item_code_is_built_from_the_category(string $category, string $expectedCode): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post('/items', $this->itemInput(['kategori_item' => $category]))
            ->assertSessionHasNoErrors();

        $this->assertSame([$expectedCode], DB::table('items')->pluck('code_item')->all());
    }

    public function test_manual_item_create_ignores_a_submitted_code_and_links_serials_to_the_new_code(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post('/items', $this->itemInput([
                'code_item' => 'MANUAL-1',
                'is_serialized' => 1,
                'serials' => [['serial_number' => 'SN-1', 'tahun_produksi' => 2026]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('items', ['code_item' => 'SC-MSN-0001', 'stock' => 1]);
        $this->assertDatabaseHas('item_units', ['serial_number' => 'SN-1', 'code_item' => 'SC-MSN-0001']);
        $this->assertDatabaseCount('items', 1);
    }

    public function test_item_import_numbers_each_abbreviation_separately_from_its_highest_generated_code(): void
    {
        $this->insertItem('SC-MSN-0041');
        $this->insertItem('SC-MSN-LAMA');

        $this->actingAs($this->userWithRole('super_admin'))
            ->postJson('/api/masterdata/items/import', $this->itemImport([
                ['nama_item' => 'Piston', 'kategori_item' => 'Mesin'],
                ['nama_item' => 'Saringan', 'kategori_item' => 'Filter', 'is_serialized' => true, 'serial_number' => 'SN-F', 'tahun_produksi' => 2026],
                ['nama_item' => 'Klep', 'kategori_item' => 'Mesin', 'code_item' => 'MANUAL-1'],
                ['nama_item' => 'Injektor', 'kategori_item' => 'Mesin', 'is_serialized' => true, 'serial_number' => 'SN-I', 'tahun_produksi' => 2025],
            ]))
            ->assertOk()
            ->assertJson(['imported' => 4, 'serial_units_imported' => 2]);

        $this->assertSame(
            ['Injektor' => 'SC-MSN-0044', 'Klep' => 'SC-MSN-0043', 'Piston' => 'SC-MSN-0042', 'Saringan' => 'SC-FLT-0001'],
            DB::table('items')->whereIn('nama_item', ['Piston', 'Saringan', 'Klep', 'Injektor'])->orderBy('nama_item')->pluck('code_item', 'nama_item')->all(),
        );
        $this->assertSame(['SN-F' => 'SC-FLT-0001', 'SN-I' => 'SC-MSN-0044'], DB::table('item_units')->orderBy('serial_number')->pluck('code_item', 'serial_number')->all());
    }

    public function test_changing_the_category_does_not_change_the_item_code(): void
    {
        $this->insertItem('SC-MSN-0007');

        $this->actingAs($this->userWithRole('super_admin'))
            ->put('/items/SC-MSN-0007', $this->itemInput(['kategori_item' => 'Filter', 'code_item' => 'SC-FLT-0001']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('items', ['code_item' => 'SC-MSN-0007', 'kategori_item' => 'Filter']);
    }

    public function test_item_create_and_import_are_rejected_after_9999_without_saving_anything(): void
    {
        $this->insertItem('SC-MSN-9999');
        $this->actingAs($this->userWithRole('super_admin'));

        $this->from('/items')->followingRedirects()->post('/items', $this->itemInput())
            ->assertSee('sudah mencapai batas SC-MSN-9999');
        $this->postJson('/api/masterdata/items/import', $this->itemImport([
            ['kategori_item' => 'Filter'],
            ['nama_item' => 'Klep', 'kategori_item' => 'Mesin'],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code_item' => 'sudah mencapai batas SC-MSN-9999']);

        $this->assertDatabaseCount('items', 1);
    }

    public function test_item_template_and_import_dialog_have_no_code_column(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        $path = tempnam(sys_get_temp_dir(), 'template');
        file_put_contents($path, $this->get('/api/masterdata/items/template')->assertOk()->streamedContent());
        $sheet = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet();
        unlink($path);
        $page = $this->get('/items')->assertOk()->assertSee('Kode dibuat otomatis')->assertDontSee('name="code_item"', false);
        preg_match('/data-columns="([^"]*)"/', $page->getContent(), $matches);

        $this->assertSame('Nama Suku Cadang', $sheet->getCell('A4')->getValue());
        $this->assertSame(
            ['nama_item', 'kategori_item', 'satuan_item', 'is_serialized', 'serial_number', 'tahun_produksi'],
            array_column(json_decode(html_entity_decode($matches[1]), true), 'key'),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function itemInput(array $overrides = []): array
    {
        return [...['nama_item' => 'Fuel Injector', 'kategori_item' => 'Mesin', 'satuan_item' => 'pcs'], ...$overrides];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{columns: list<string>, rows: list<array<string, mixed>>}
     */
    private function itemImport(array $rows): array
    {
        return [
            'columns' => ['nama_item', 'kategori_item', 'satuan_item', 'is_serialized', 'serial_number', 'tahun_produksi'],
            'rows' => array_map(fn (array $row): array => $this->itemInput($row), $rows),
        ];
    }

    private function insertItem(string $code): void
    {
        DB::table('items')->insert(['code_item' => $code, 'nama_item' => $code, 'kategori_item' => 'Mesin', 'satuan_item' => 'pcs']);
    }
}
