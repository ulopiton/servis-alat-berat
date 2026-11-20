<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            if (! Schema::hasColumn('items', 'stock')) {
                $table->unsignedInteger('stock')->default(0);
            }
            if (! Schema::hasColumn('items', 'reserved_stock')) {
                $table->unsignedInteger('reserved_stock')->default(0);
            }
            if (! Schema::hasColumn('items', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (! Schema::hasColumn('items', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        if (Schema::hasTable('stock_movements')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                if (! Schema::hasColumn('stock_movements', 'quantity_status')) {
                    $table->string('quantity_status', 16)->default('out');
                }
                if (! Schema::hasColumn('stock_movements', 'quantity')) {
                    $table->unsignedInteger('quantity')->default(1);
                }
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE stock_movements MODIFY quantity_status ENUM('in', 'out', 'returned') NOT NULL DEFAULT 'out'");
            }
            if (Schema::hasColumn('stock_movements', 'tipe') && Schema::hasColumn('stock_movements', 'qty')) {
                DB::table('stock_movements')->update([
                    'quantity_status' => DB::raw('tipe'),
                    'quantity' => DB::raw('qty'),
                ]);
            }
        }

        // The old schema did not store item quantities. Reconstruct what can
        // be derived safely from serialized units and the movement ledger.
        if (Schema::hasTable('item_units')) {
            DB::table('items')->update([
                'stock' => DB::raw("(SELECT COUNT(*) FROM item_units WHERE item_units.code_item = items.code_item AND item_units.status IN ('available', 'reserved'))"),
                'reserved_stock' => DB::raw("(SELECT COUNT(*) FROM item_units WHERE item_units.code_item = items.code_item AND item_units.status = 'reserved')"),
            ]);
        }
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'quantity_status')) {
            $stockSql = DB::getDriverName() === 'mysql'
                ? "GREATEST(0, (SELECT COALESCE(SUM(CASE quantity_status WHEN 'in' THEN quantity WHEN 'out' THEN -quantity ELSE 0 END), 0) FROM stock_movements WHERE stock_movements.code_item = items.code_item))"
                : "MAX(0, (SELECT COALESCE(SUM(CASE quantity_status WHEN 'in' THEN quantity WHEN 'out' THEN -quantity ELSE 0 END), 0) FROM stock_movements WHERE stock_movements.code_item = items.code_item))";
            DB::table('items')->where('is_serialized', false)->update(['stock' => DB::raw($stockSql)]);
        }

        if (Schema::hasTable('item_units')) {
            Schema::table('item_units', function (Blueprint $table): void {
                if (! Schema::hasColumn('item_units', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (! Schema::hasColumn('item_units', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        Schema::table('work_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('work_orders', 'mechanic_name')) {
                $table->unsignedBigInteger('mechanic_name')->nullable();
            }
            if (! Schema::hasColumn('work_orders', 'completed_by')) {
                $table->unsignedBigInteger('completed_by')->nullable();
            }
            if (! Schema::hasColumn('work_orders', 'started_at')) {
                $table->timestamp('started_at')->nullable();
            }
            if (! Schema::hasColumn('work_orders', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
        });

        if (Schema::hasTable('stock_movements')) {
            Schema::table('stock_movements', function (Blueprint $table): void {
                if (Schema::hasColumn('stock_movements', 'wo_number')) {
                    $table->string('wo_number', 20)->nullable()->change();
                }
            });

        }
    }

    public function down(): void
    {
        // This is a data repair migration. Keep the repaired columns and
        // normalized ledger values on rollback to avoid discarding live stock.
    }
};
