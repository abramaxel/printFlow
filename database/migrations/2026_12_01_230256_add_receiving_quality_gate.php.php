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
        // 1) ITEM BPB: pisah diterima / diterima-baik / ditolak (UC-16)
        //    Kolom lama `quantity` DIPERTAHANKAN sampai Kelompok D
        //    mengubah GoodsReceipt — agar tidak ada kode yang rusak.
        // ============================================================
        Schema::table('purchase_receipt_items', function (Blueprint $t) {
            if (!Schema::hasColumn('purchase_receipt_items', 'quantity_received'))     $t->decimal('quantity_received', 15, 4)->nullable();
            if (!Schema::hasColumn('purchase_receipt_items', 'quantity_accepted'))     $t->decimal('quantity_accepted', 15, 4)->nullable();
            if (!Schema::hasColumn('purchase_receipt_items', 'quantity_rejected'))     $t->decimal('quantity_rejected', 15, 4)->default(0);
            if (!Schema::hasColumn('purchase_receipt_items', 'rejection_reason_code')) $t->string('rejection_reason_code', 40)->nullable();
            if (!Schema::hasColumn('purchase_receipt_items', 'rejection_reason'))      $t->text('rejection_reason')->nullable();
            if (!Schema::hasColumn('purchase_receipt_items', 'is_outside_pr'))         $t->boolean('is_outside_pr')->default(false);

            // Referensi PR pindah ke TINGKAT ITEM (Bagian 8: bukan di header)
            if (!Schema::hasColumn('purchase_receipt_items', 'purchase_request_id')) {
                $t->foreignId('purchase_request_id')->nullable()->constrained('purchase_requests')->nullOnDelete();
            }
            // Tautan batch bahan yang terbentuk dari penerimaan
            if (!Schema::hasColumn('purchase_receipt_items', 'material_batch_id')) {
                $t->foreignId('material_batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            }
        });

        // Backfill data lama: seluruh qty lama dianggap diterima baik
        DB::statement('UPDATE purchase_receipt_items SET quantity_received = quantity WHERE quantity_received IS NULL');
        DB::statement('UPDATE purchase_receipt_items SET quantity_accepted = quantity WHERE quantity_accepted IS NULL');

        // Salin referensi PR dari header ke item (header belum dihapus)
        DB::statement('
            UPDATE purchase_receipt_items i
            SET purchase_request_id = r.purchase_request_id
            FROM purchase_receipts r
            WHERE i.purchase_receipt_id = r.id
              AND i.purchase_request_id IS NULL
              AND r.purchase_request_id IS NOT NULL
        ');

        // I6/UC-16: diterima = baik + ditolak (hanya bila kolom baru sudah diisi)
        DB::statement('ALTER TABLE purchase_receipt_items DROP CONSTRAINT IF EXISTS pri_qty_split_check');
        DB::statement('
            ALTER TABLE purchase_receipt_items ADD CONSTRAINT pri_qty_split_check
            CHECK (quantity_received IS NULL OR (quantity_accepted IS NOT NULL AND quantity_received = quantity_accepted + quantity_rejected))
        ');

        // PR-05: penolakan wajib berkode alasan
        DB::statement('ALTER TABLE purchase_receipt_items DROP CONSTRAINT IF EXISTS pri_reject_reason_check');
        DB::statement('
            ALTER TABLE purchase_receipt_items ADD CONSTRAINT pri_reject_reason_check
            CHECK (quantity_rejected = 0 OR rejection_reason_code IS NOT NULL)
        ');

        // ============================================================
        // 2) HEADER BPB: selisih faktur = CATATAN KLAIM, bukan pembukuan
        // ============================================================
        Schema::table('purchase_receipts', function (Blueprint $t) {
            if (!Schema::hasColumn('purchase_receipts', 'supplier_invoice_total')) $t->decimal('supplier_invoice_total', 15, 2)->nullable();
            if (!Schema::hasColumn('purchase_receipts', 'acknowledged_total'))      $t->decimal('acknowledged_total', 15, 2)->nullable();
            if (!Schema::hasColumn('purchase_receipts', 'claim_note'))              $t->text('claim_note')->nullable();
        });
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE purchase_receipt_items DROP CONSTRAINT IF EXISTS pri_reject_reason_check');
        DB::statement('ALTER TABLE purchase_receipt_items DROP CONSTRAINT IF EXISTS pri_qty_split_check');

        Schema::table('purchase_receipts', function (Blueprint $t) {
            foreach (['claim_note', 'acknowledged_total', 'supplier_invoice_total'] as $c) {
                if (Schema::hasColumn('purchase_receipts', $c)) $t->dropColumn($c);
            }
        });

        Schema::table('purchase_receipt_items', function (Blueprint $t) {
            foreach (['material_batch_id', 'purchase_request_id'] as $c) {
                if (Schema::hasColumn('purchase_receipt_items', $c)) $t->dropConstrainedForeignId($c);
            }
            foreach (['is_outside_pr', 'rejection_reason', 'rejection_reason_code', 'quantity_rejected', 'quantity_accepted', 'quantity_received'] as $c) {
                if (Schema::hasColumn('purchase_receipt_items', $c)) $t->dropColumn($c);
            }
        });
    }
};