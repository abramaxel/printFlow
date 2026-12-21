<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_deliveries', function (Blueprint $t) {
            if (!Schema::hasColumn('order_deliveries', 'delivery_code'))
                $t->string('delivery_code', 80)->nullable()->after('notes');
            if (!Schema::hasColumn('order_deliveries', 'qc_cycle_tag'))
                $t->unsignedInteger('qc_cycle_tag')->nullable()->after('delivery_code');
        });
        Schema::table('order_deliveries', function (Blueprint $t) {
            $t->index('delivery_code');
        });
    }
    public function down(): void
    {
        Schema::table('order_deliveries', function (Blueprint $t) {
            $t->dropIndex(['delivery_code']);
            $t->dropColumn(['delivery_code', 'qc_cycle_tag']);
        });
    }
};