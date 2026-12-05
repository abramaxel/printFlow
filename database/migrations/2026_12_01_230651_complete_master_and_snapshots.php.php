<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================================
        // 1) MASTER BAHAN (UC-05, T-3)
        //    purchase_price DIPISAH dari price_per_m2 (harga jual)
        //    agar harga beli tidak lagi menimpa basis harga pesanan.
        // ============================================================
        Schema::table('materials', function (Blueprint $t) {
            if (!Schema::hasColumn('materials', 'code'))                   $t->string('code', 40)->nullable();
            if (!Schema::hasColumn('materials', 'purchase_price'))         $t->decimal('purchase_price', 15, 2)->default(0);
            if (!Schema::hasColumn('materials', 'sheet_length'))           $t->decimal('sheet_length', 15, 4)->nullable(); // cm
            if (!Schema::hasColumn('materials', 'sheet_width'))            $t->decimal('sheet_width', 15, 4)->nullable();  // cm
            if (!Schema::hasColumn('materials', 'minimum_order_quantity')) $t->decimal('minimum_order_quantity', 15, 4)->default(0);
            if (!Schema::hasColumn('materials', 'order_multiple'))         $t->decimal('order_multiple', 15, 4)->default(1);
        });

        DB::statement('UPDATE materials SET code = UPPER(slug) WHERE code IS NULL');
        DB::statement('UPDATE materials SET purchase_price = price_per_m2 WHERE purchase_price = 0');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS materials_code_unique ON materials (code) WHERE code IS NOT NULL');
        DB::statement('ALTER TABLE materials DROP CONSTRAINT IF EXISTS materials_order_multiple_check');
        DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_order_multiple_check CHECK (order_multiple > 0)');
        DB::statement('ALTER TABLE materials DROP CONSTRAINT IF EXISTS materials_moq_check');
        DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_moq_check CHECK (minimum_order_quantity >= 0)');

        // ============================================================
        // 2) CUPLIKAN PESANAN (UC-10) — ukuran METER + versi BOM
        //    Master sizes boleh berubah; cuplikan pesanan tidak.
        // ============================================================
        Schema::table('order_items', function (Blueprint $t) {
            if (!Schema::hasColumn('order_items', 'length_m'))       $t->decimal('length_m', 15, 4)->nullable();
            if (!Schema::hasColumn('order_items', 'width_m'))        $t->decimal('width_m', 15, 4)->nullable();
            if (!Schema::hasColumn('order_items', 'bom_version'))    $t->unsignedInteger('bom_version')->nullable();
            if (!Schema::hasColumn('order_items', 'service_bom_id')) {
                $t->foreignId('service_bom_id')->nullable()->constrained('service_boms')->nullOnDelete();
            }
        });
        // Backfill dari master ukuran (cm -> m) untuk pesanan lama
        DB::statement('
            UPDATE order_items oi
            SET length_m = s.height_cm / 100.0, width_m = s.width_cm / 100.0
            FROM sizes s
            WHERE oi.size_id = s.id AND oi.length_m IS NULL AND s.height_cm IS NOT NULL
        ');

        // ============================================================
        // 3) BOM (UC-06) — satu versi aktif per layanan, versi tak boleh dobel
        // ============================================================
        Schema::table('service_boms', function (Blueprint $t) {
            if (!Schema::hasColumn('service_boms', 'dimension_required')) $t->boolean('dimension_required')->default(true);
        });
        // Kode bukan lagi unik global: tiap versi punya baris sendiri
        DB::statement('ALTER TABLE service_boms DROP CONSTRAINT IF EXISTS service_boms_code_unique');
        DB::statement('CREATE INDEX IF NOT EXISTS service_boms_code_idx ON service_boms (code)');

        // Bila ada >1 versi aktif per layanan, sisakan versi tertinggi
        DB::statement('
            UPDATE service_boms SET is_active = false
            WHERE id IN (
                SELECT id FROM (
                    SELECT id, ROW_NUMBER() OVER (PARTITION BY service_id ORDER BY version DESC, id DESC) AS rn
                    FROM service_boms WHERE is_active = true
                ) x WHERE x.rn > 1
            )
        ');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS sb_one_active_per_service ON service_boms (service_id) WHERE is_active = true');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS sb_service_version_unique ON service_boms (service_id, version)');

        // ============================================================
        // 4) BATCH BAHAN (UC-15) — status blokir + asal BPB
        // ============================================================
        Schema::table('material_batches', function (Blueprint $t) {
            if (!Schema::hasColumn('material_batches', 'blocked_reason'))           $t->text('blocked_reason')->nullable();
            if (!Schema::hasColumn('material_batches', 'purchase_receipt_item_id')) {
                $t->foreignId('purchase_receipt_item_id')->nullable()->constrained('purchase_receipt_items')->nullOnDelete();
            }
        });
        DB::statement('ALTER TABLE material_batches DROP CONSTRAINT IF EXISTS material_batches_status_check');
        DB::statement("ALTER TABLE material_batches ADD CONSTRAINT material_batches_status_check CHECK (status IN ('active','depleted','expired','blocked'))");

        // ============================================================
        // 5) MUTASI (UC-09, I8, I9) — saldo sesudah + tautan + idempotensi
        // ============================================================
        Schema::table('material_movements', function (Blueprint $t) {
            if (!Schema::hasColumn('material_movements', 'balance_after'))       $t->decimal('balance_after', 15, 4)->nullable();
            if (!Schema::hasColumn('material_movements', 'idempotency_key'))     $t->string('idempotency_key', 64)->nullable();
            if (!Schema::hasColumn('material_movements', 'material_batch_id')) {
                $t->foreignId('material_batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            }
            if (!Schema::hasColumn('material_movements', 'production_batch_id')) {
                $t->foreignId('production_batch_id')->nullable()->constrained('production_batches')->nullOnDelete();
            }
        });
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS mm_idempotency_unique ON material_movements (idempotency_key) WHERE idempotency_key IS NOT NULL');

        // Selaraskan sub-tipe lama ke taksonomi spesifikasi (no-op bila kosong)
        DB::statement("UPDATE material_movements SET sub_type = 'increase'        WHERE sub_type = 'purchase_receipt'");
        DB::statement("UPDATE material_movements SET sub_type = 'production'      WHERE sub_type = 'production_issue'");
        DB::statement("UPDATE material_movements SET sub_type = 'opening_balance' WHERE sub_type = 'initial'");

        // Tipe mutasi hanya 5 nilai spesifikasi ('transfer' dihapus dari komentar lama)
        DB::statement('ALTER TABLE material_movements DROP CONSTRAINT IF EXISTS mm_type_check');
        DB::statement("ALTER TABLE material_movements ADD CONSTRAINT mm_type_check CHECK (movement_type IN ('in','out','reserve','release','adjustment'))");

        // ============================================================
        // 6) PR (UC-08, I6) — lifecycle resmi + batas diterima
        // ============================================================
        DB::statement("UPDATE purchase_requests SET status = 'approved' WHERE status = 'ordered'");
        DB::statement('ALTER TABLE purchase_requests DROP CONSTRAINT IF EXISTS pr_status_check');
        DB::statement("ALTER TABLE purchase_requests ADD CONSTRAINT pr_status_check CHECK (status IN ('pending','approved','partially_received','received','cancelled','closed_short'))");
        DB::statement('ALTER TABLE purchase_requests DROP CONSTRAINT IF EXISTS pr_received_le_approved');
        DB::statement('ALTER TABLE purchase_requests ADD CONSTRAINT pr_received_le_approved CHECK (approved_quantity IS NULL OR received_quantity <= approved_quantity)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE purchase_requests DROP CONSTRAINT IF EXISTS pr_received_le_approved');
        DB::statement('ALTER TABLE purchase_requests DROP CONSTRAINT IF EXISTS pr_status_check');
        DB::statement('ALTER TABLE material_movements DROP CONSTRAINT IF EXISTS mm_type_check');
        DB::statement('DROP INDEX IF EXISTS mm_idempotency_unique');

        Schema::table('material_movements', function (Blueprint $t) {
            foreach (['production_batch_id', 'material_batch_id'] as $c) {
                if (Schema::hasColumn('material_movements', $c)) $t->dropConstrainedForeignId($c);
            }
            foreach (['idempotency_key', 'balance_after'] as $c) {
                if (Schema::hasColumn('material_movements', $c)) $t->dropColumn($c);
            }
        });

        DB::statement('ALTER TABLE material_batches DROP CONSTRAINT IF EXISTS material_batches_status_check');
        DB::statement("ALTER TABLE material_batches ADD CONSTRAINT material_batches_status_check CHECK (status IN ('active','depleted','expired'))");
        Schema::table('material_batches', function (Blueprint $t) {
            if (Schema::hasColumn('material_batches', 'purchase_receipt_item_id')) $t->dropConstrainedForeignId('purchase_receipt_item_id');
            if (Schema::hasColumn('material_batches', 'blocked_reason')) $t->dropColumn('blocked_reason');
        });

        DB::statement('DROP INDEX IF EXISTS sb_service_version_unique');
        DB::statement('DROP INDEX IF EXISTS sb_one_active_per_service');
        Schema::table('service_boms', function (Blueprint $t) {
            if (Schema::hasColumn('service_boms', 'dimension_required')) $t->dropColumn('dimension_required');
        });

        Schema::table('order_items', function (Blueprint $t) {
            if (Schema::hasColumn('order_items', 'service_bom_id')) $t->dropConstrainedForeignId('service_bom_id');
            foreach (['bom_version', 'width_m', 'length_m'] as $c) {
                if (Schema::hasColumn('order_items', $c)) $t->dropColumn($c);
            }
        });

        DB::statement('ALTER TABLE materials DROP CONSTRAINT IF EXISTS materials_moq_check');
        DB::statement('ALTER TABLE materials DROP CONSTRAINT IF EXISTS materials_order_multiple_check');
        DB::statement('DROP INDEX IF EXISTS materials_code_unique');
        Schema::table('materials', function (Blueprint $t) {
            foreach (['order_multiple', 'minimum_order_quantity', 'sheet_width', 'sheet_length', 'purchase_price', 'code'] as $c) {
                if (Schema::hasColumn('materials', $c)) $t->dropColumn($c);
            }
        });
    }
};