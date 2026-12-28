<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasterdataCodeGenerator
{
    public const MAX_NUMBER = 999;

    public const MAX_ITEM_NUMBER = 9999;

    private const TABLES = [
        'drivers' => ['column' => 'kode_driver', 'prefix' => 'SPR-', 'label' => 'Kode sopir'],
        'mechanics' => ['column' => 'mechanic_code', 'prefix' => 'MEC-', 'label' => 'Kode mekanik'],
    ];

    /**
     * Insert rows with sequential codes, continuing from the highest existing code.
     *
     * @param  'drivers'|'mechanics'  $table
     * @param  list<array<string, mixed>>  $rows
     *
     * @throws ValidationException when the codes run out or the lock cannot be obtained
     */
    public function insert(string $table, array $rows, string $errorBag = 'default'): void
    {
        ['column' => $column, 'prefix' => $prefix, 'label' => $label] = self::TABLES[$table];

        $this->locked($table, $column, $label, $errorBag, function () use ($table, $rows, $column, $prefix, $label, $errorBag): void {
            $lastNumber = (int) substr((string) DB::table($table)->max($column), strlen($prefix));
            $available = self::MAX_NUMBER - $lastNumber;

            if (count($rows) > $available) {
                $this->failOutOfNumbers($column, $label, $prefix.self::MAX_NUMBER, $available, count($rows), $errorBag);
            }

            DB::table($table)->insert(array_map(
                static fn (array $row, int $index): array => [
                    ...$row,
                    $column => $prefix.str_pad((string) ($lastNumber + $index + 1), 3, '0', STR_PAD_LEFT),
                ],
                $rows,
                array_keys($rows),
            ));
        });
    }

    /**
     * Insert spare parts with codes such as SC-MSN-0001, numbered separately per category abbreviation.
     *
     * @param  list<array<string, mixed>>  $rows  Each row needs a `kategori_item`.
     * @param  Closure(list<string>): void  $afterInsert  Receives the codes in row order, inside the same transaction.
     *
     * @throws ValidationException when the codes run out or the lock cannot be obtained
     */
    public function insertItems(array $rows, Closure $afterInsert, string $errorBag = 'default'): void
    {
        $this->locked('items', 'code_item', 'Kode suku cadang', $errorBag, function () use ($rows, $afterInsert, $errorBag): void {
            $prefixes = array_map(
                fn (array $row): string => 'SC-'.$this->categoryAbbreviation($row['kategori_item']).'-',
                $rows,
            );
            $lastNumbers = [];

            foreach (array_count_values($prefixes) as $prefix => $requested) {
                $lastNumbers[$prefix] = $this->lastItemNumber($prefix);
                $available = self::MAX_ITEM_NUMBER - $lastNumbers[$prefix];

                if ($requested > $available) {
                    $this->failOutOfNumbers('code_item', 'Kode suku cadang', $prefix.self::MAX_ITEM_NUMBER, $available, $requested, $errorBag);
                }
            }

            $codes = [];
            foreach ($prefixes as $index => $prefix) {
                $codes[] = $prefix.str_pad((string) ++$lastNumbers[$prefix], 4, '0', STR_PAD_LEFT);
                $rows[$index]['code_item'] = $codes[$index];
            }

            DB::table('items')->insert($rows);
            $afterInsert($codes);
        });
    }

    /**
     * The first letter followed by consonants; categories too short for that keep their first letters.
     */
    private function categoryAbbreviation(string $category): string
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($category)));

        if ($letters === '') {
            return 'UMM';
        }

        $abbreviation = $letters[0].preg_replace('/[AEIOU]/', '', substr($letters, 1));

        return substr(strlen($abbreviation) >= 3 ? $abbreviation : $letters, 0, 3);
    }

    /**
     * Highest number among generated codes only, so codes typed by hand in the past are not counted.
     */
    private function lastItemNumber(string $prefix): int
    {
        return (int) DB::table('items')
            ->where('code_item', 'like', "{$prefix}%")
            ->pluck('code_item')
            ->map(static fn (string $code): string => substr($code, strlen($prefix)))
            ->filter(static fn (string $number): bool => preg_match('/^\d{4}$/', $number) === 1)
            ->max();
    }

    /**
     * Run the insert while holding the lock of one table.
     *
     * The lock is taken outside the transaction so the next request only reads after this one commits.
     * The unique index on the code column remains the last safeguard.
     */
    private function locked(string $table, string $column, string $label, string $errorBag, Closure $insert): void
    {
        $lock = Cache::lock("masterdata-code:{$table}", 30);

        try {
            $lock->block(10);
        } catch (LockTimeoutException) {
            $this->fail($column, "{$label} sedang dibuat oleh proses lain. Coba beberapa saat lagi.", $errorBag);
        }

        try {
            DB::transaction($insert);
        } finally {
            $lock->release();
        }
    }

    private function failOutOfNumbers(string $column, string $label, string $limit, int $available, int $requested, string $errorBag): never
    {
        $this->fail($column, $available <= 0
            ? "{$label} sudah mencapai batas {$limit}. Data tidak disimpan."
            : "{$label} hanya tersisa {$available} nomor sampai batas {$limit}, sedangkan data yang ditambahkan {$requested}. Data tidak disimpan.", $errorBag);
    }

    private function fail(string $column, string $message, string $errorBag): never
    {
        throw ValidationException::withMessages([$column => $message])->errorBag($errorBag);
    }
}
