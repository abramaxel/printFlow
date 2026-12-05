<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel append-only (I9) tidak boleh menerima UPDATE/DELETE dari aksi FK.
     * Semua FK-nya diubah ke RESTRICT: induk tidak bisa dihapus selama jejak ada.
     * [tabel, kolom, tabel_induk, nama_constraint]
     */
    private array $targets = [
        ['material_movements', 'user_id', 'users', 'material_movements_user_id_foreign'],
        ['material_movements', 'material_batch_id', 'material_batches', 'material_movements_material_batch_id_foreign'],
        ['material_movements', 'production_batch_id', 'production_batches', 'material_movements_production_batch_id_foreign'],

        ['qc_inspections', 'production_batch_id', 'production_batches', 'qc_inspections_production_batch_id_foreign'],
        ['qc_inspections', 'inspected_by', 'users', 'qc_inspections_inspected_by_foreign'],
        ['qc_inspections', 'corrects_id', 'qc_inspections', 'qc_inspections_corrects_id_foreign'],

        ['decision_overrides', 'actor_id', 'users', 'decision_overrides_actor_id_foreign'],

        ['purchase_request_histories', 'purchase_request_id', 'purchase_requests', 'purchase_request_histories_purchase_request_id_foreign'],
        ['purchase_request_histories', 'actor_id', 'users', 'purchase_request_histories_actor_id_foreign'],

        ['production_status_histories', 'production_batch_id', 'production_batches', 'production_status_histories_production_batch_id_foreign'],
        ['production_status_histories', 'changed_by', 'users', 'production_status_histories_changed_by_foreign'],

        ['system_parameter_histories', 'system_parameter_id', 'system_parameters', 'system_parameter_histories_system_parameter_id_foreign'],
        ['system_parameter_histories', 'changed_by', 'users', 'system_parameter_histories_changed_by_foreign'],

        ['user_email_histories', 'user_id', 'users', 'user_email_histories_user_id_foreign'],
        ['user_email_histories', 'changed_by', 'users', 'user_email_histories_changed_by_foreign'],
    ];

    private function apply(string $action): void
    {
        foreach ($this->targets as [$table, $column, $ref, $name]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) continue;
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} FOREIGN KEY ({$column}) REFERENCES {$ref}(id) ON DELETE {$action}");
        }
    }

    public function up(): void
    {
        $this->apply('RESTRICT');
    }

    public function down(): void
    {
        $this->apply('SET NULL');
    }
};