<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) QC (UC-23, I5): lulus + cacat = diperiksa
        if (!Schema::hasTable('qc_inspections')) {
            Schema::create('qc_inspections', function (Blueprint $t) {
                $t->id();
                $t->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
                $t->unsignedInteger('cycle_number')->default(1);
                $t->decimal('inspected_quantity', 15, 4);
                $t->decimal('passed_quantity', 15, 4);
                $t->decimal('defect_quantity', 15, 4);
                $t->string('evidence_file')->nullable();
                $t->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
                $t->boolean('is_correction')->default(false);   // catatan koreksi append-only
                $t->foreignId('corrects_id')->nullable()->constrained('qc_inspections')->nullOnDelete();
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->index(['production_batch_id', 'cycle_number'], 'qc_batch_cycle_idx');
            });
            DB::statement('ALTER TABLE qc_inspections ADD CONSTRAINT qc_sum_check CHECK (inspected_quantity = passed_quantity + defect_quantity)');
        }

        // 2) PENGIRIMAN PER BATCH (UC-24) — boleh parsial
        if (!Schema::hasTable('order_deliveries')) {
            Schema::create('order_deliveries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
                $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->decimal('delivered_quantity', 15, 4);
                $t->string('delivery_method', 20)->default('pickup');
                $t->string('recipient_name')->nullable();
                $t->string('proof_file')->nullable();
                $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('delivered_at')->useCurrent();
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->index(['order_id', 'delivered_at'], 'od_order_idx');
            });
        }

        // 3) JEJAK STATUS PRODUKSI (UC-14)
        if (!Schema::hasTable('production_status_histories')) {
            Schema::create('production_status_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
                $t->string('from_status', 30)->nullable();
                $t->string('to_status', 30);
                $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->index(['production_batch_id', 'created_at'], 'psh_batch_idx');
            });
        }

        // 4) STATUS SINKRONISASI MRP PER PESANAN (UC-10, T-10)
        if (!Schema::hasTable('order_mrp_states')) {
            Schema::create('order_mrp_states', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $t->string('sync_status', 20)->default('pending'); // pending|synced|blocked|needs_reexplode
                $t->timestamp('payment_verified_at')->nullable();
                $t->string('last_change_type', 30)->nullable();    // design_only|deadline_only|material_change
                $t->boolean('needs_reexplode')->default(false);
                $t->text('blocked_reason')->nullable();
                $t->timestamp('last_synced_at')->nullable();
                $t->timestamps();
            });
        }

        // 5) PENGELUARAN NON-PRODUKSI (UC-25)
        if (!Schema::hasTable('non_production_issues')) {
            Schema::create('non_production_issues', function (Blueprint $t) {
                $t->id();
                $t->string('issue_type', 30);
                $t->foreignId('material_id')->constrained()->restrictOnDelete();
                $t->foreignId('material_batch_id')->nullable()->constrained('material_batches')->restrictOnDelete();
                $t->decimal('quantity', 15, 4);
                $t->string('unit', 20);
                $t->decimal('unit_cost', 15, 2)->default(0);
                $t->decimal('total_cost', 15, 2)->default(0);
                $t->text('reason');
                $t->string('reference_type')->nullable();
                $t->unsignedBigInteger('reference_id')->nullable();
                $t->string('evidence_file')->nullable();
                $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $t->string('idempotency_key', 64)->nullable()->unique();
                $t->timestamp('issued_at')->useCurrent();
                $t->timestamps();
                $t->index(['material_id', 'issue_type', 'issued_at'], 'npi_mat_idx');
            });
            DB::statement("ALTER TABLE non_production_issues ADD CONSTRAINT npi_type_check CHECK (issue_type IN ('return_to_supplier','sample_print','machine_test','damage_writeoff','expired_writeoff'))");
        }

        // 6) CUPLIKAN STATUS BAHAN (T-9) — HANYA tampilan, aturan S1
        if (!Schema::hasTable('material_status_snapshots')) {
            Schema::create('material_status_snapshots', function (Blueprint $t) {
                $t->id();
                $t->foreignId('material_id')->unique()->constrained()->cascadeOnDelete();
                $t->timestamp('computed_at');
                $t->decimal('s', 15, 4)->default(0);
                $t->decimal('b', 15, 4)->default(0);
                $t->decimal('u', 15, 4)->default(0);
                $t->decimal('r', 15, 4)->default(0);
                $t->decimal('n', 15, 4)->default(0);
                $t->decimal('rop_star', 15, 4)->default(0);
                $t->string('status', 20)->default('aman');       // mendesak|peringatan|aman|berlebih
                $t->string('urgency', 20)->default('normal');    // critical|warning|normal
                $t->decimal('valuation', 15, 2)->default(0);
                $t->json('qualifiers_json')->nullable();
                $t->timestamps();
                $t->index('computed_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('material_status_snapshots');
        Schema::dropIfExists('non_production_issues');
        Schema::dropIfExists('order_mrp_states');
        Schema::dropIfExists('production_status_histories');
        Schema::dropIfExists('order_deliveries');
        Schema::dropIfExists('qc_inspections');
    }
};