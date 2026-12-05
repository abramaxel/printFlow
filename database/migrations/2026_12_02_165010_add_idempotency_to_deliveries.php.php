<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_deliveries', function (Blueprint $t) {
            if (!Schema::hasColumn('order_deliveries', 'idempotency_key')) $t->string('idempotency_key', 64)->nullable();
        });
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS od_idempotency_unique ON order_deliveries (idempotency_key) WHERE idempotency_key IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS od_idempotency_unique');
        Schema::table('order_deliveries', function (Blueprint $t) {
            if (Schema::hasColumn('order_deliveries', 'idempotency_key')) $t->dropColumn('idempotency_key');
        });
    }
};