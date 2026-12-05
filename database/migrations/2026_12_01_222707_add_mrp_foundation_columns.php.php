<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Safety stock (ROP* = max(d·L + SS, min)) + kunci pembekuan opname
        Schema::table('materials', function (Blueprint $t) {
            if (!Schema::hasColumn('materials', 'safety_stock')) {
                $t->decimal('safety_stock', 15, 4)->default(0);
            }
            if (!Schema::hasColumn('materials', 'opname_locked_at')) {
                $t->timestamp('opname_locked_at')->nullable();
            }
        });

        // 2) Basis komponen BOM: area (m2) atau unit (pcs) — Persamaan 2.1
        Schema::table('service_bom_items', function (Blueprint $t) {
            if (!Schema::hasColumn('service_bom_items', 'basis_type')) {
                $t->string('basis_type', 10)->default('area');
            }
        });
        DB::statement('ALTER TABLE service_bom_items DROP CONSTRAINT IF EXISTS service_bom_items_basis_type_check');
        DB::statement("ALTER TABLE service_bom_items ADD CONSTRAINT service_bom_items_basis_type_check CHECK (basis_type IN ('area','unit'))");

        // 3) Kuantitas disetujui & diterima pada PR — invarian I6
        Schema::table('purchase_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('purchase_requests', 'approved_quantity')) {
                $t->decimal('approved_quantity', 15, 4)->nullable();
            }
            if (!Schema::hasColumn('purchase_requests', 'received_quantity')) {
                $t->decimal('received_quantity', 15, 4)->default(0);
            }
        });
        DB::statement("UPDATE purchase_requests SET approved_quantity = requested_quantity WHERE approved_quantity IS NULL AND status IN ('approved','ordered','partially_received','received')");
        DB::statement("UPDATE purchase_requests SET received_quantity = requested_quantity WHERE status = 'received' AND received_quantity = 0");

        // 4) Opname: waktu hitung + harapan + granularitas batch — UC-17
        Schema::table('stock_opname_items', function (Blueprint $t) {
            if (!Schema::hasColumn('stock_opname_items', 'snapshot_at')) {
                $t->timestamp('snapshot_at')->nullable();
            }
            if (!Schema::hasColumn('stock_opname_items', 'counted_at')) {
                $t->timestamp('counted_at')->nullable();
            }
            if (!Schema::hasColumn('stock_opname_items', 'expected_quantity')) {
                $t->decimal('expected_quantity', 15, 4)->nullable();
            }
            if (!Schema::hasColumn('stock_opname_items', 'material_batch_id')) {
                $t->foreignId('material_batch_id')->nullable()
                  ->constrained('material_batches')->nullOnDelete();
            }
        });

        DB::statement('UPDATE stock_opname_items SET snapshot_at = created_at WHERE snapshot_at IS NULL');
        DB::statement('UPDATE stock_opname_items SET expected_quantity = system_qty WHERE expected_quantity IS NULL');

        // Unik lama menghalangi hitung per batch → ganti dua indeks parsial
        DB::statement('ALTER TABLE stock_opname_items DROP CONSTRAINT IF EXISTS stock_opname_items_stock_opname_id_material_id_unique');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS soi_unique_no_batch ON stock_opname_items (stock_opname_id, material_id) WHERE material_batch_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS soi_unique_with_batch ON stock_opname_items (stock_opname_id, material_id, material_batch_id) WHERE material_batch_id IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS soi_unique_with_batch');
        DB::statement('DROP INDEX IF EXISTS soi_unique_no_batch');

        Schema::table('stock_opname_items', function (Blueprint $t) {
            if (Schema::hasColumn('stock_opname_items', 'material_batch_id')) {
                $t->dropConstrainedForeignId('material_batch_id');
            }
            foreach (['expected_quantity', 'counted_at', 'snapshot_at'] as $c) {
                if (Schema::hasColumn('stock_opname_items', $c)) $t->dropColumn($c);
            }
            $t->unique(['stock_opname_id', 'material_id']);
        });

        Schema::table('purchase_requests', function (Blueprint $t) {
            foreach (['received_quantity', 'approved_quantity'] as $c) {
                if (Schema::hasColumn('purchase_requests', $c)) $t->dropColumn($c);
            }
        });

        DB::statement('ALTER TABLE service_bom_items DROP CONSTRAINT IF EXISTS service_bom_items_basis_type_check');
        Schema::table('service_bom_items', function (Blueprint $t) {
            if (Schema::hasColumn('service_bom_items', 'basis_type')) $t->dropColumn('basis_type');
        });

        Schema::table('materials', function (Blueprint $t) {
            foreach (['opname_locked_at', 'safety_stock'] as $c) {
                if (Schema::hasColumn('materials', $c)) $t->dropColumn($c);
            }
        });
    }
};