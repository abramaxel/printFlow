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
        // 1) PARAMETER SISTEM (UC-04, T-12) — 12 parameter Bagian 7
        // ============================================================
        if (!Schema::hasTable('system_parameters')) {
            Schema::create('system_parameters', function (Blueprint $t) {
                $t->id();
                $t->string('key', 60)->unique();
                $t->text('value');
                $t->string('type', 20)->default('string');   // int|decimal|bool|string
                $t->string('label', 120)->nullable();
                $t->text('description')->nullable();
                $t->timestamps();
            });

            $seed = [
                ['ordering_cost',               '50000', 'decimal', 'Biaya pemesanan (S_cost)'],
                ['holding_cost_rate',           '0.20',  'decimal', 'Tarif biaya simpan tahunan (0 < x <= 1)'],
                ['expiry_warning_days',         '30',    'int',     'Ambang peringatan kedaluwarsa'],
                ['usage_observation_days',      '30',    'int',     'Jendela pengamatan pemakaian (>= 7)'],
                ['pr_reject_cooldown_days',     '1',     'int',     'Jeda pengajuan ulang setelah PR ditolak'],
                ['customer_dormancy_days',      '90',    'int',     'Batas dormansi pelanggan'],
                ['opname_freeze_timeout_hours', '8',     'int',     'Batas pembekuan opname'],
                ['opname_freeze_default',       'false', 'bool',    'Pembekuan opname bawaan NONAKTIF'],
                ['max_rework_cycles',           '3',     'int',     'Batas siklus cetak ulang sebelum keputusan Owner'],
                ['recurring_min_transactions',  '8',     'int',     'Ambang transaksi keluar untuk EOQ'],
                ['reservation_aging_days',      '30',    'int',     'Umur reservasi menggantung (T-11)'],
                ['mrp_horizon_days',            '14',    'int',     'Cakrawala catatan MRP bertahap (7..60)'],
            ];
            foreach ($seed as [$key, $val, $type, $label]) {
                DB::table('system_parameters')->insert([
                    'key' => $key, 'value' => $val, 'type' => $type, 'label' => $label,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // 2) RIWAYAT PARAMETER — perubahan hanya prospektif
        if (!Schema::hasTable('system_parameter_histories')) {
            Schema::create('system_parameter_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('system_parameter_id')->constrained()->cascadeOnDelete();
                $t->string('key', 60);
                $t->text('old_value')->nullable();
                $t->text('new_value');
                $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->text('reason')->nullable();
                $t->timestamps();
                $t->index(['key', 'created_at']);
            });
        }

        // 3) KEPUTUSAN MELEWATI PERINGATAN (PR-05) — wajib untuk semua modul
        if (!Schema::hasTable('decision_overrides')) {
            Schema::create('decision_overrides', function (Blueprint $t) {
                $t->id();
                $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('actor_role', 30)->nullable();
                $t->string('module', 50);
                $t->string('entity_type', 80);
                $t->unsignedBigInteger('entity_id')->nullable();
                $t->string('warning_code', 60);
                $t->text('message');
                $t->text('reason');                       // alasan wajib dari pelaku
                $t->json('context_json')->nullable();     // angka saat keputusan diambil
                $t->timestamps();
                $t->index(['module', 'entity_type', 'entity_id'], 'do_entity_idx');
                $t->index(['actor_id', 'created_at'], 'do_actor_idx');
            });
        }

        // 4) RIWAYAT KEPUTUSAN PR (UC-08, S4)
        if (!Schema::hasTable('purchase_request_histories')) {
            Schema::create('purchase_request_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
                $t->string('action', 30);                 // approve|reject|cancel|close_short|receive
                $t->string('from_status', 20)->nullable();
                $t->string('to_status', 20)->nullable();
                $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('actor_role', 30)->nullable();
                $t->text('reason')->nullable();
                $t->json('context_json')->nullable();
                $t->timestamps();
                $t->index(['purchase_request_id', 'created_at'], 'prh_pr_idx');
            });
        }

        // 5) Kolom PR yang belum ada (T1-35) — lifecycle & alasan
        Schema::table('purchase_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('purchase_requests', 'estimated_arrival_date')) $t->date('estimated_arrival_date')->nullable();
            if (!Schema::hasColumn('purchase_requests', 'rejection_reason'))       $t->text('rejection_reason')->nullable();
            if (!Schema::hasColumn('purchase_requests', 'cancellation_reason'))    $t->text('cancellation_reason')->nullable();
            if (!Schema::hasColumn('purchase_requests', 'shortage_note'))          $t->text('shortage_note')->nullable();
            if (!Schema::hasColumn('purchase_requests', 'self_approved'))          $t->boolean('self_approved')->default(false);
            if (!Schema::hasColumn('purchase_requests', 'has_override'))           $t->boolean('has_override')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $t) {
            foreach (['has_override','self_approved','shortage_note','cancellation_reason','rejection_reason','estimated_arrival_date'] as $c) {
                if (Schema::hasColumn('purchase_requests', $c)) $t->dropColumn($c);
            }
        });
        Schema::dropIfExists('purchase_request_histories');
        Schema::dropIfExists('decision_overrides');
        Schema::dropIfExists('system_parameter_histories');
        Schema::dropIfExists('system_parameters');
    }
};