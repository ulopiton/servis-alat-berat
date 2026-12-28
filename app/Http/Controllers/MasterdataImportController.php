<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use App\Services\MasterdataCodeGenerator;
use App\Support\ExcelSheetStyler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterdataImportController extends Controller
{
    private const ENTITIES = [
        'items' => [
            'permission' => 'items.import',
            'title' => 'Suku Cadang',
            'template' => [
                'nama_item' => ['Nama Suku Cadang', 'Fuel Injector'],
                'kategori_item' => ['Kategori', 'Filter'],
                'satuan_item' => ['Satuan', 'pcs'],
                'is_serialized' => ['Memiliki Nomor Seri', 'TRUE / FALSE'],
                'serial_number' => ['Nomor Seri', 'SN-MSN-2026-503798'],
                'tahun_produksi' => ['Tahun Produksi', '2026'],
            ],
            'table' => 'items',
            'columns' => ['nama_item', 'kategori_item', 'satuan_item', 'is_serialized', 'serial_number', 'tahun_produksi'],
            'table_columns' => ['nama_item', 'kategori_item', 'satuan_item', 'is_serialized'],
            'rules' => [
                'nama_item' => ['required', 'string', 'max:255'],
                'kategori_item' => ['required', 'string', 'max:255'],
                'satuan_item' => ['required', 'string', 'max:20'],
                'is_serialized' => ['required', 'boolean'],
                'serial_number' => ['nullable', 'string', 'max:30', 'unique:item_units,serial_number'],
                'tahun_produksi' => ['nullable', 'integer', 'min:1900'],
            ],
            'defaults' => ['is_serialized' => false, 'serial_number' => null, 'tahun_produksi' => null],
            'unique_in_file' => ['serial_number'],
        ],
        'drivers' => [
            'permission' => 'drivers.import',
            'title' => 'Driver',
            'template' => [
                'nama_driver' => ['Nama', 'Budi Santoso'],
            ],
            'table' => 'drivers',
            'columns' => ['nama_driver'],
            'rules' => [
                'nama_driver' => ['required', 'string', 'max:255', 'regex:/^[\pL ]+$/u', 'unique:drivers,nama_driver'],
            ],
            'unique_in_file' => ['nama_driver'],
        ],
        'mechanics' => [
            'permission' => 'mechanics.import',
            'title' => 'Mekanik',
            'template' => [
                'mechanic_name' => ['Nama', 'Eko Tri Kurniawan'],
            ],
            'table' => 'mechanics',
            'columns' => ['mechanic_name'],
            'rules' => [
                'mechanic_name' => ['required', 'string', 'max:255', 'regex:/^[\pL ]+$/u', 'unique:mechanics,mechanic_name'],
            ],
            'unique_in_file' => ['mechanic_name'],
        ],
        'vehicles' => [
            'permission' => 'vehicles.import',
            'title' => 'Kendaraan',
            'template' => [
                'plat_kendaraan' => ['Plat Kendaraan', 'BE 6234 USW'],
                'nomor_body' => ['Nomor Body', 'BD-TYT-001'],
                'merek_kendaraan' => ['Merek Kendaraan', 'Toyota Innova Reborn'],
                'nama_driver' => ['Driver', '-'],
            ],
            'table' => 'vehicles',
            'columns' => ['plat_kendaraan', 'nomor_body', 'merek_kendaraan', 'nama_driver'],
            'table_columns' => ['plat_kendaraan', 'nomor_body', 'merek_kendaraan', 'id_driver'],
            'rules' => [
                'plat_kendaraan' => ['required', 'string', 'max:11'],
                'nomor_body' => ['required', 'string', 'max:11', 'unique:vehicles,nomor_body'],
                'merek_kendaraan' => ['nullable', 'string', 'max:255'],
                'nama_driver' => ['nullable', 'string', 'max:255'],
            ],
            'defaults' => ['nama_driver' => null], ['merek_kendaraan' => null],
            'unique_in_file' => ['plat_kendaraan', 'nomor_body'],
        ],
    ];

    public function template(Request $request, string $entity): StreamedResponse
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);
        $config = self::ENTITIES[$entity];
        abort_unless($request->user()->can($config['permission']), 403);

        $headers = array_column($config['template'], 0);
        $examples = array_column($config['template'], 1);
        $spreadsheet = ExcelSheetStyler::build(
            'Template Import '.$config['title'],
            ['Isi data mulai baris di bawah contoh. Jangan ubah judul kolom.'],
            $headers,
            [$examples],
            'Template',
        );

        return response()->streamDownload(
            static fn () => ExcelSheetStyler::stream($spreadsheet),
            'template-'.$entity.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function store(Request $request, MasterdataCodeGenerator $codes, string $entity): JsonResponse
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);
        $config = self::ENTITIES[$entity];
        abort_unless($request->user()->can($config['permission']), 403);

        $validator = Validator::make($request->all(), [
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['required', 'string'],
            'rows' => ['required', 'array', 'min:1', 'max:1000'],
            'rows.*' => ['required', 'array'],
            'row_numbers' => ['sometimes', 'array'],
            'row_numbers.*' => ['integer', 'min:1'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Payload impor tidak valid.', 'errors' => $validator->errors()], 422);
        }

        $columns = array_values(array_unique($request->input('columns')));
        $expected = $config['columns'];
        sort($columns);
        $sortedExpected = $expected;
        sort($sortedExpected);
        if ($columns !== $sortedExpected) {
            return response()->json(['message' => 'Kolom payload tidak sesuai konfigurasi masterdata.'], 422);
        }

        $rows = array_map(function (array $row) use ($config, $entity): array {
            foreach ($config['defaults'] ?? [] as $column => $default) {
                if (! array_key_exists($column, $row) || $row[$column] === null || $row[$column] === '') {
                    $row[$column] = $default;
                }
            }

            if (array_key_exists('is_serialized', $row)) {
                $serialized = filter_var($row['is_serialized'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($serialized !== null) {
                    $row['is_serialized'] = (int) $serialized;
                }
            }

            if ($entity === 'vehicles') {
                foreach (['plat_kendaraan', 'nomor_body', 'nama_driver'] as $column) {
                    $row[$column] = trim((string) ($row[$column] ?? ''));
                }
                $row['plat_kendaraan'] = strtoupper($row['plat_kendaraan']);
                $unformattedPlate = preg_replace('/\\s+/', '', $row['plat_kendaraan']);
                if (preg_match('/^([A-Z]{1,2})(\\d{1,4})([A-Z]{0,3})$/', $unformattedPlate, $matches)) {
                    $row['plat_kendaraan'] = trim(implode(' ', array_filter([$matches[1], $matches[2], $matches[3]])));
                } else {
                    $row['plat_kendaraan'] = preg_replace('/\\s+/', ' ', $row['plat_kendaraan']);
                }
                $row['nomor_body'] = strtoupper($row['nomor_body']);
                if ($row['nama_driver'] === '-' || $row['nama_driver'] === '') {
                    $row['nama_driver'] = null;
                }
            }

            return $row;
        }, array_values($request->input('rows')));
        $errors = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            $rules = $config['rules'];
            if ($entity === 'items') {
                $rules['tahun_produksi'][] = 'max:'.(now()->year + 1);
                if ((int) ($row['is_serialized'] ?? 0) === 1) {
                    $rules['serial_number'][] = 'required';
                    $rules['tahun_produksi'][] = 'required';
                } else {
                    $rules['serial_number'][] = 'prohibited_unless:is_serialized,1';
                    $rules['tahun_produksi'][] = 'prohibited_unless:is_serialized,1';
                }
            }
            if ($entity === 'vehicles' && filled($row['nama_driver'] ?? null)) {
                $rules['nama_driver'][] = function (string $attribute, mixed $value, \Closure $fail): void {
                    $driverExists = DB::table('drivers')
                        ->whereRaw('LOWER(TRIM(nama_driver)) = ?', [mb_strtolower(trim((string) $value))])
                        ->where('is_active', true)
                        ->exists();
                    if (! $driverExists) {
                        $fail('Nama driver tidak ditemukan atau driver tidak aktif. Kosongkan kolom Driver atau gunakan tanda "-" jika kendaraan belum ditugaskan.');
                    }
                };
            }
            if ($entity === 'vehicles') {
                $rules['plat_kendaraan'][] = function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = preg_replace('/\\s+/', '', strtoupper((string) $value));
                    if (DB::table('vehicles')->whereRaw("REPLACE(UPPER(plat_kendaraan), ' ', '') = ?", [$normalized])->exists()) {
                        $fail('Plat kendaraan sudah digunakan.');
                    }
                };
            }
            $rowValidator = Validator::make($row, $rules);
            foreach ($config['unique_in_file'] as $key) {
                $value = trim((string) ($row[$key] ?? ''));
                $normalized = mb_strtolower($value);
                if ($value !== '' && isset($seen[$key][$normalized])) {
                    $rowValidator->errors()->add($key, "Nilai {$key} duplikat pada baris impor.");
                }
                if ($value !== '') {
                    $seen[$key][$normalized] = true;
                }
            }
            if ($rowValidator->fails()) {
                foreach ($rowValidator->errors()->messages() as $field => $messages) {
                    $errors["rows.{$index}.{$field}"] = array_map(
                        fn (string $message): string => 'Baris '.($request->input("row_numbers.{$index}", $index + 2)).': '.$message,
                        $messages,
                    );
                }
            }
        }

        if ($errors !== []) {
            AuditLog::record('masterdata.import', $entity, null, 'rejected', [
                'reason' => 'validation',
                'row_count' => count($rows),
                'invalid_field_count' => count($errors),
            ]);

            return response()->json(['message' => 'Perbaiki data yang bermasalah sebelum mengimpor.', 'errors' => $errors], 422);
        }

        $driversByName = $entity === 'vehicles'
            ? DB::table('drivers')->where('is_active', true)->get(['id_driver', 'nama_driver'])
                ->keyBy(static fn (object $driver): string => mb_strtolower(trim($driver->nama_driver)))
            : collect();

        $insertRows = array_map(function (array $row) use ($config, $entity, $driversByName): array {
            if ($entity === 'vehicles') {
                $driverKey = $row['nama_driver'] ? mb_strtolower(trim($row['nama_driver'])) : null;

                return [
                    'plat_kendaraan' => $row['plat_kendaraan'],
                    'nomor_body' => $row['nomor_body'],
                    'merek_kendaraan' => $row['merek_kendaraan'],
                    'id_driver' => $driverKey ? $driversByName->get($driverKey)?->id_driver : null,
                ];
            }
            $record = [];
            foreach ($config['table_columns'] ?? $config['columns'] as $column) {
                $record[$column] = $row[$column];
            }
            if (in_array($entity, ['drivers', 'mechanics'], true)) {
                $record['is_active'] = true;
            }

            return $record;
        }, $rows);

        $units = $entity === 'items'
            ? array_filter($rows, static fn (array $row): bool => (int) ($row['is_serialized'] ?? 0) === 1)
            : [];

        if (in_array($entity, ['drivers', 'mechanics'], true)) {
            $codes->insert($entity, $insertRows);
        } elseif ($entity === 'items') {
            $codes->insertItems($insertRows, static function (array $itemCodes) use ($units): void {
                $unitRows = [];
                foreach ($units as $index => $row) {
                    $unitRows[] = [
                        'serial_number' => $row['serial_number'],
                        'code_item' => $itemCodes[$index],
                        'tahun_produksi' => $row['tahun_produksi'],
                        'status' => 'available',
                    ];
                }

                if ($unitRows !== []) {
                    DB::table('item_units')->insert($unitRows);
                }
            });
        } else {
            DB::table($config['table'])->insert($insertRows);
        }

        AuditLog::record('masterdata.import', $entity, null, 'success', [
            'imported' => count($insertRows),
            'serial_units_imported' => count($units),
        ]);

        $message = count($insertRows).' data berhasil diimpor.';
        if ($units !== []) {
            $message .= ' Termasuk '.count($units).' unit nomor seri.';
        }

        return response()->json([
            'message' => $message,
            'imported' => count($insertRows),
            'serial_units_imported' => count($units),
        ]);
    }
}
