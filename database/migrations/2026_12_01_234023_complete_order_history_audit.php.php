<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_histories', function (Blueprint $t) {
            if (!Schema::hasColumn('order_histories', 'action'))       $t->string('action', 40)->nullable();
            if (!Schema::hasColumn('order_histories', 'actor_role'))   $t->string('actor_role', 30)->nullable();
            if (!Schema::hasColumn('order_histories', 'warning_code')) $t->string('warning_code', 60)->nullable();
            if (!Schema::hasColumn('order_histories', 'context_json')) $t->json('context_json')->nullable();
        });

        // Peristiwa non-status (mis. priority_bump, eta_update) tidak punya new_status.
        DB::statement('ALTER TABLE order_histories ALTER COLUMN new_status DROP NOT NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS oh_order_created_idx ON order_histories (order_id, created_at)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS oh_order_created_idx');
        DB::statement("UPDATE order_histories SET new_status = 'unknown' WHERE new_status IS NULL");
        DB::statement('ALTER TABLE order_histories ALTER COLUMN new_status SET NOT NULL');

        Schema::table('order_histories', function (Blueprint $t) {
            foreach (['context_json', 'warning_code', 'actor_role', 'action'] as $c) {
                if (Schema::hasColumn('order_histories', $c)) $t->dropColumn($c);
            }
        });
    }
};