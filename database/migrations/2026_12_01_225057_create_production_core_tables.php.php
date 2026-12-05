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
        // 1) BATCH PRODUKSI — batas = kuantitas item invoice (UC-22, I4)
        // ============================================================
        if (!Schema::hasTable('production_batches')) {
            Schema::create('production_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_number')->unique();          // PB-2026-0001
                $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_bom_id')->constrained()->restrictOnDelete();
                $table->unsignedInteger('bom_version')->default(1); // versi resep yang dicuplik
                $table->decimal('quantity', 15, 4);                 // qty batch ini
                $table->string('status', 20)->default('pending');   // pending|ready|in_production|qc|done|cancelled
                $table->string('readiness_status', 20)->default('menunggu_bahan'); // siap_produksi|menunggu_bahan
                $table->string('priority', 20)->default('normal');
                $table->date('needed_by_date')->nullable();
                $table->decimal('qc_passed_quantity', 15, 4)->default(0);
                $table->decimal('qc_defect_pending', 15, 4)->default(0); // untuk I5
                $table->unsignedInteger('rework_cycle')->default(0);
                $table->decimal('actual_material_cost', 15, 2)->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'needed_by_date']);
            });
        }

        // ============================================================
        // 2) KEBUTUHAN BAHAN PER BATCH — simpan sebelum & sesudah pembulatan
        // ============================================================
        if (!Schema::hasTable('batch_material_requirements')) {
            Schema::create('batch_material_requirements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
                $table->foreignId('material_id')->constrained()->restrictOnDelete();
                $table->string('basis_type', 10)->default('area');  // area|unit
                $table->decimal('q_pesanan', 15, 4);                 // hasil Persamaan 2.1 tahap 1
                $table->decimal('quantity_per_unit', 15, 4);
                $table->decimal('scrap_percentage', 5, 2)->default(0);
                $table->decimal('gross_before_rounding', 15, 4);     // WAJIB disimpan
                $table->decimal('gross_after_rounding', 15, 4);      // WAJIB disimpan
                $table->decimal('reserved_quantity', 15, 4)->default(0);
                $table->decimal('issued_quantity', 15, 4)->default(0);
                $table->decimal('returned_quantity', 15, 4)->default(0);
                $table->decimal('shortage_quantity', 15, 4)->default(0);
                $table->string('unit', 20);
                $table->timestamps();
                $table->unique(['production_batch_id', 'material_id']);
            });
            DB::statement("ALTER TABLE batch_material_requirements DROP CONSTRAINT IF EXISTS bmr_basis_type_check");
            DB::statement("ALTER TABLE batch_material_requirements ADD CONSTRAINT bmr_basis_type_check CHECK (basis_type IN ('area','unit'))");
        }

        // ============================================================
        // 3) RESERVASI — all-or-nothing per batch, batas U (UC-11, I1)
        //    Unik parsial: satu reservasi aktif per (batch, material)
        // ============================================================
        if (!Schema::hasTable('material_reservations')) {
            Schema::create('material_reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
                $table->foreignId('material_id')->constrained()->restrictOnDelete();
                $table->foreignId('material_batch_id')->nullable()->constrained('material_batches')->nullOnDelete(); // rencana FIFO indikatif
                $table->decimal('reserved_quantity', 15, 4);
                $table->string('status', 20)->default('active');    // active|released|consumed
                $table->timestamp('reserved_at')->useCurrent();     // = waktu verifikasi bayar (prioritas UC-11)
                $table->timestamps();
                $table->index(['material_id', 'status']);
            });
            DB::statement("ALTER TABLE material_reservations DROP CONSTRAINT IF EXISTS mr_status_check");
            DB::statement("ALTER TABLE material_reservations ADD CONSTRAINT mr_status_check CHECK (status IN ('active','released','consumed'))");
            // Idempotensi di DB: hanya SATU reservasi aktif per (batch, material)
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS mr_unique_active ON material_reservations (production_batch_id, material_id) WHERE status = \'active\'');
        }

        // ============================================================
        // 4) PENGELUARAN BAHAN PER BATCH — idempotency_key unik (UC-15, S3)
        // ============================================================
        if (!Schema::hasTable('batch_material_issues')) {
            Schema::create('batch_material_issues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
                $table->foreignId('material_id')->constrained()->restrictOnDelete();
                $table->foreignId('material_batch_id')->constrained('material_batches')->restrictOnDelete();
                $table->foreignId('requirement_id')->nullable()->constrained('batch_material_requirements')->nullOnDelete();
                $table->decimal('quantity', 15, 4);
                $table->decimal('unit_cost', 15, 2);                 // dari batch FIFO, bukan harga master
                $table->decimal('total_cost', 15, 2);
                $table->string('issue_type', 20)->default('production'); // production|rework
                $table->unsignedInteger('rework_cycle')->default(0);
                $table->boolean('deviation_from_fifo')->default(false);
                $table->text('deviation_reason')->nullable();        // wajib bila deviation true (PR-05)
                $table->string('idempotency_key', 64)->unique();     // S3: FIFO satu klik atomik
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at')->useCurrent();
                $table->timestamps();
                $table->index(['production_batch_id', 'material_id']);
                $table->index(['material_batch_id', 'issued_at']);
            });
            DB::statement("ALTER TABLE batch_material_issues DROP CONSTRAINT IF EXISTS bmi_issue_type_check");
            DB::statement("ALTER TABLE batch_material_issues ADD CONSTRAINT bmi_issue_type_check CHECK (issue_type IN ('production','rework'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_material_issues');
        Schema::dropIfExists('material_reservations');
        Schema::dropIfExists('batch_material_requirements');
        Schema::dropIfExists('production_batches');
    }
};