<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            if (!Schema::hasColumn('order_items', 'design_option')) {
                $t->string('design_option', 20)->default('upload')->after('design_file');
            }
            if (!Schema::hasColumn('order_items', 'design_fee')) {
                $t->decimal('design_fee', 15, 2)->default(0)->after('design_option');
            }
        });

        DB::table('order_items')->whereNull('design_option')->update(['design_option' => 'upload']);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            if (Schema::hasColumn('order_items', 'design_fee')) $t->dropColumn('design_fee');
            if (Schema::hasColumn('order_items', 'design_option')) $t->dropColumn('design_option');
        });
    }
};