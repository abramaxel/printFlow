<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders','spk_number'))     $t->string('spk_number')->nullable()->unique();
            if (!Schema::hasColumn('orders','assigned_to'))    $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('orders','assigned_at'))    $t->timestamp('assigned_at')->nullable();
            if (!Schema::hasColumn('orders','spk_printed_at')) $t->timestamp('spk_printed_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('orders', function (Blueprint $t) {
            foreach (['spk_number','assigned_to','assigned_at','spk_printed_at'] as $c)
                if (Schema::hasColumn('orders',$c)) $t->dropColumn($c);
        });
    }
};
