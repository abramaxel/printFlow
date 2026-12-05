<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ganti aksi hapus FK menjadi RESTRICT (larangan hapus fisik master/akun). */
    private function restrict(string $table, string $column, string $ref, string $name): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) return;
        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} FOREIGN KEY ({$column}) REFERENCES {$ref}(id) ON DELETE RESTRICT");
    }

    private function cascade(string $table, string $column, string $ref, string $name): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) return;
        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} FOREIGN KEY ({$column}) REFERENCES {$ref}(id) ON DELETE CASCADE");
    }

    /** Tabel jejak audit: tidak boleh disunting atau dihapus (I9). */
    private array $appendOnly = [
        'material_movements',
        'qc_inspections',
        'decision_overrides',
        'purchase_request_histories',
        'production_status_histories',
        'system_parameter_histories',
        'user_email_histories',
    ];

    public function up(): void
    {
        // ============================================================
        // 1) FK: larang hapus fisik master & akun (T1-25)
        // ============================================================
        $this->restrict('materials',            'category_id', 'categories', 'materials_category_id_foreign');
        $this->restrict('services',             'category_id', 'categories', 'services_category_id_foreign');
        $this->restrict('material_batches',     'material_id', 'materials',  'material_batches_material_id_foreign');
        $this->restrict('service_boms',         'service_id',  'services',   'service_boms_service_id_foreign');
        $this->restrict('order_items',          'service_id',  'services',   'order_items_service_id_foreign');
        $this->restrict('order_items',          'material_id', 'materials',  'order_items_material_id_foreign');
        $this->restrict('order_items',          'order_id',    'orders',     'order_items_order_id_foreign');
        $this->restrict('orders',               'user_id',     'users',      'orders_user_id_foreign');
        $this->restrict('invoices',             'order_id',    'orders',     'invoices_order_id_foreign');
        $this->restrict('payments',             'invoice_id',  'invoices',   'payments_invoice_id_foreign');
        $this->restrict('payments',             'user_id',     'users',      'payments_user_id_foreign');
        $this->restrict('order_histories',      'order_id',    'orders',     'order_histories_order_id_foreign');
        $this->restrict('order_histories',      'user_id',     'users',      'order_histories_user_id_foreign');
        $this->restrict('production_incidents', 'order_id',    'orders',     'production_incidents_order_id_foreign');
        $this->restrict('production_incidents', 'reported_by', 'users',      'production_incidents_reported_by_foreign');
        // Jejak pengeluaran bahan tidak boleh hilang bila batch dihapus
        $this->restrict('batch_material_issues', 'production_batch_id', 'production_batches', 'batch_material_issues_production_batch_id_foreign');

        // ============================================================
        // 2) I2 + I1(sebagian): saldo tidak boleh negatif
        //    Catatan: I1 penuh (R <= U, U = S - B) ditegakkan di service
        //    dengan urutan kunci konsisten; di DB kita jaga R <= S.
        // ============================================================
        DB::statement('ALTER TABLE materials DROP CONSTRAINT IF EXISTS materials_stock_nonneg');
        DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_stock_nonneg CHECK (stock >= 0 AND stock_reserved >= 0)');
        DB::statement('ALTER TABLE materials DROP CONSTRAINT IF EXISTS materials_reserved_le_stock');
        DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_reserved_le_stock CHECK (stock_reserved <= stock)');

        DB::statement('ALTER TABLE material_batches DROP CONSTRAINT IF EXISTS mb_qty_bounds');
        DB::statement('ALTER TABLE material_batches ADD CONSTRAINT mb_qty_bounds CHECK (initial_quantity > 0 AND remaining_quantity >= 0 AND remaining_quantity <= initial_quantity)');

        DB::statement('ALTER TABLE batch_material_requirements DROP CONSTRAINT IF EXISTS bmr_qty_nonneg');
        DB::statement('ALTER TABLE batch_material_requirements ADD CONSTRAINT bmr_qty_nonneg CHECK (reserved_quantity >= 0 AND issued_quantity >= 0 AND returned_quantity >= 0 AND shortage_quantity >= 0)');

        DB::statement('ALTER TABLE material_reservations DROP CONSTRAINT IF EXISTS mr_qty_positive');
        DB::statement('ALTER TABLE material_reservations ADD CONSTRAINT mr_qty_positive CHECK (reserved_quantity > 0)');

        DB::statement('ALTER TABLE batch_material_issues DROP CONSTRAINT IF EXISTS bmi_qty_positive');
        DB::statement('ALTER TABLE batch_material_issues ADD CONSTRAINT bmi_qty_positive CHECK (quantity > 0)');

        DB::statement('ALTER TABLE production_batches DROP CONSTRAINT IF EXISTS pb_qty_positive');
        DB::statement('ALTER TABLE production_batches ADD CONSTRAINT pb_qty_positive CHECK (quantity > 0 AND qc_passed_quantity >= 0 AND qc_defect_pending >= 0)');

        // PR-05: penyimpangan FIFO wajib beralasan
        DB::statement('ALTER TABLE batch_material_issues DROP CONSTRAINT IF EXISTS bmi_deviation_reason_check');
        DB::statement('ALTER TABLE batch_material_issues ADD CONSTRAINT bmi_deviation_reason_check CHECK (deviation_from_fifo = false OR (deviation_reason IS NOT NULL AND length(trim(deviation_reason)) > 0))');

        // ============================================================
        // 3) I9: append-only untuk semua tabel jejak audit
        // ============================================================
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit_append_only() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'I9: tabel % bersifat append-only, % tidak diizinkan', TG_TABLE_NAME, TG_OP;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        foreach ($this->appendOnly as $t) {
            if (!Schema::hasTable($t)) continue;
            DB::statement("DROP TRIGGER IF EXISTS {$t}_append_only ON {$t}");
            DB::statement("CREATE TRIGGER {$t}_append_only BEFORE UPDATE OR DELETE ON {$t} FOR EACH ROW EXECUTE FUNCTION audit_append_only()");
        }

        // ============================================================
        // 4) I3: SUM(remaining_quantity) = stock untuk bahan ber-batch
        //    DEFERRABLE INITIALLY DEFERRED -> diperiksa saat COMMIT,
        //    sehingga state antara di dalam transaksi tidak salah tuduh.
        // ============================================================
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_batch_sum() RETURNS trigger AS $$
            DECLARE
                mid bigint; s numeric; bsum numeric; tracked boolean;
            BEGIN
                mid := COALESCE(NEW.material_id, OLD.material_id);
                SELECT stock, is_batch_tracked INTO s, tracked FROM materials WHERE id = mid;
                IF tracked IS TRUE THEN
                    SELECT COALESCE(SUM(remaining_quantity), 0) INTO bsum
                    FROM material_batches WHERE material_id = mid;
                    IF bsum <> s THEN
                        RAISE EXCEPTION 'I3: SUM(remaining_quantity)=% <> stock=% untuk material_id=%', bsum, s, mid;
                    END IF;
                END IF;
                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS i3_batch_sum ON material_batches');
        DB::statement('CREATE CONSTRAINT TRIGGER i3_batch_sum AFTER INSERT OR UPDATE OR DELETE ON material_batches DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION check_batch_sum()');

        DB::statement('DROP TRIGGER IF EXISTS i3_stock_sum ON materials');
        DB::statement('CREATE CONSTRAINT TRIGGER i3_stock_sum AFTER UPDATE OF stock, is_batch_tracked ON materials DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION check_batch_sum()');

        // ============================================================
        // 5) I7: batch kedaluwarsa/terblokir tidak boleh dipakai produksi
        // ============================================================
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_issue_batch_usable() RETURNS trigger AS $$
            DECLARE d date; st text;
            BEGIN
                SELECT expiry_date, status INTO d, st FROM material_batches WHERE id = NEW.material_batch_id;
                IF st IN ('expired', 'blocked') OR (d IS NOT NULL AND d < CURRENT_DATE) THEN
                    RAISE EXCEPTION 'I7: batch % kedaluwarsa/terblokir, tidak boleh dipakai produksi', NEW.material_batch_id;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::statement('DROP TRIGGER IF EXISTS i7_issue_batch ON batch_material_issues');
        DB::statement('CREATE TRIGGER i7_issue_batch BEFORE INSERT ON batch_material_issues FOR EACH ROW EXECUTE FUNCTION check_issue_batch_usable()');

        // UC-25: contoh cetak & uji mesin tidak boleh batch kedaluwarsa;
        //        retur & hapusbuku BOLEH.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_nonprod_batch_usable() RETURNS trigger AS $$
            DECLARE d date; st text;
            BEGIN
                IF NEW.issue_type IN ('sample_print', 'machine_test') AND NEW.material_batch_id IS NOT NULL THEN
                    SELECT expiry_date, status INTO d, st FROM material_batches WHERE id = NEW.material_batch_id;
                    IF st IN ('expired', 'blocked') OR (d IS NOT NULL AND d < CURRENT_DATE) THEN
                        RAISE EXCEPTION 'UC-25: % tidak boleh memakai batch kedaluwarsa/terblokir', NEW.issue_type;
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::statement('DROP TRIGGER IF EXISTS uc25_nonprod_batch ON non_production_issues');
        DB::statement('CREATE TRIGGER uc25_nonprod_batch BEFORE INSERT ON non_production_issues FOR EACH ROW EXECUTE FUNCTION check_nonprod_batch_usable()');

        // ============================================================
        // 6) Email: satu email satu pengguna, huruf kecil (T1-24)
        // ============================================================
        DB::statement('UPDATE users SET email = LOWER(email) WHERE email <> LOWER(email)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_email_lower_unique ON users (LOWER(email))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_email_lower_unique');

        DB::statement('DROP TRIGGER IF EXISTS uc25_nonprod_batch ON non_production_issues');
        DB::statement('DROP TRIGGER IF EXISTS i7_issue_batch ON batch_material_issues');
        DB::statement('DROP TRIGGER IF EXISTS i3_stock_sum ON materials');
        DB::statement('DROP TRIGGER IF EXISTS i3_batch_sum ON material_batches');
        DB::statement('DROP FUNCTION IF EXISTS check_nonprod_batch_usable()');
        DB::statement('DROP FUNCTION IF EXISTS check_issue_batch_usable()');
        DB::statement('DROP FUNCTION IF EXISTS check_batch_sum()');

        foreach ($this->appendOnly as $t) {
            if (Schema::hasTable($t)) DB::statement("DROP TRIGGER IF EXISTS {$t}_append_only ON {$t}");
        }
        DB::statement('DROP FUNCTION IF EXISTS audit_append_only()');

        foreach ([
            ['batch_material_issues', 'bmi_deviation_reason_check'],
            ['batch_material_issues', 'bmi_qty_positive'],
            ['production_batches', 'pb_qty_positive'],
            ['material_reservations', 'mr_qty_positive'],
            ['batch_material_requirements', 'bmr_qty_nonneg'],
            ['material_batches', 'mb_qty_bounds'],
            ['materials', 'materials_reserved_le_stock'],
            ['materials', 'materials_stock_nonneg'],
        ] as [$t, $c]) {
            if (Schema::hasTable($t)) DB::statement("ALTER TABLE {$t} DROP CONSTRAINT IF EXISTS {$c}");
        }

        $this->cascade('production_incidents', 'reported_by', 'users',      'production_incidents_reported_by_foreign');
        $this->cascade('production_incidents', 'order_id',    'orders',     'production_incidents_order_id_foreign');
        $this->cascade('order_histories',      'user_id',     'users',      'order_histories_user_id_foreign');
        $this->cascade('order_histories',      'order_id',    'orders',     'order_histories_order_id_foreign');
        $this->cascade('payments',             'user_id',     'users',      'payments_user_id_foreign');
        $this->cascade('payments',             'invoice_id',  'invoices',   'payments_invoice_id_foreign');
        $this->cascade('invoices',             'order_id',    'orders',     'invoices_order_id_foreign');
        $this->cascade('orders',               'user_id',     'users',      'orders_user_id_foreign');
        $this->cascade('order_items',          'order_id',    'orders',     'order_items_order_id_foreign');
        $this->cascade('order_items',          'material_id', 'materials',  'order_items_material_id_foreign');
        $this->cascade('order_items',          'service_id',  'services',   'order_items_service_id_foreign');
        $this->cascade('service_boms',         'service_id',  'services',   'service_boms_service_id_foreign');
        $this->cascade('material_batches',     'material_id', 'materials',  'material_batches_material_id_foreign');
        $this->cascade('services',             'category_id', 'categories', 'services_category_id_foreign');
        $this->cascade('materials',            'category_id', 'categories', 'materials_category_id_foreign');
    }
};