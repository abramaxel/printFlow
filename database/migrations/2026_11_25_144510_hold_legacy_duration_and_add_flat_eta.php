<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ===== HOLD FITUR LAMA (tidak di-drop, riwayat aman) =====
        if (Schema::hasTable('processing_durations')) {
            if (!Schema::hasColumn('processing_durations', 'is_legacy')) {
                Schema::table('processing_durations', function (Blueprint $t) {
                    $t->boolean('is_legacy')->default(false)->after('is_active');
                });
            }
            DB::table('processing_durations')->update(['is_active' => false, 'is_legacy' => true]);
        }

        // ===== ORDERS: estimasi flat + antrian + hold kesepakatan =====
        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders', 'estimated_work_days')) {
                $t->decimal('estimated_work_days', 5, 1)->default(3)->after('status');
            }
            if (!Schema::hasColumn('orders', 'estimated_finish_at')) {
                $t->date('estimated_finish_at')->nullable()->after('estimated_work_days');
            }
            if (!Schema::hasColumn('orders', 'queue_position')) {
                $t->unsignedInteger('queue_position')->nullable()->after('estimated_finish_at');
            }
            if (!Schema::hasColumn('orders', 'production_started_at')) {
                $t->timestamp('production_started_at')->nullable()->after('queue_position');
            }
            if (!Schema::hasColumn('orders', 'is_priority')) {
                $t->boolean('is_priority')->default(false)->after('production_started_at');
            }
            if (!Schema::hasColumn('orders', 'is_on_hold')) {
                $t->boolean('is_on_hold')->default(false)->after('is_priority');
            }
            if (!Schema::hasColumn('orders', 'hold_reason')) {
                $t->string('hold_reason', 500)->nullable()->after('is_on_hold');
            }
            if (!Schema::hasColumn('orders', 'hold_agreed_at')) {
                $t->timestamp('hold_agreed_at')->nullable()->after('hold_reason');
            }
            if (!Schema::hasColumn('orders', 'hold_agreed_by')) {
                $t->foreignId('hold_agreed_by')->nullable()->constrained('users')->nullOnDelete()->after('hold_agreed_at');
            }
            if (!Schema::hasColumn('orders', 'pre_hold_deadline')) {
                $t->date('pre_hold_deadline')->nullable()->after('hold_agreed_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            foreach (['estimated_work_days','estimated_finish_at','queue_position','production_started_at','is_priority','is_on_hold','hold_reason','hold_agreed_at','hold_agreed_by','pre_hold_deadline'] as $c) {
                if (Schema::hasColumn('orders', $c)) $t->dropColumn($c);
            }
        });
    }
};