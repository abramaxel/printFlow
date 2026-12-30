<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders','spk_key'))         $t->string('spk_key',32)->nullable()->unique();
            if (!Schema::hasColumn('orders','spk_print_count')) $t->unsignedInteger('spk_print_count')->default(0);
        });
        foreach (DB::table('orders')->whereNotNull('spk_number')->whereNull('spk_key')->pluck('id') as $id) {
            DB::table('orders')->where('id',$id)->update(['spk_key' => Str::lower(Str::random(20))]);
        }
        if (!Schema::hasTable('spk_scans')) {
            Schema::create('spk_scans', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('spk_number',40)->nullable();
                $t->string('action',24);
                $t->string('note',500)->nullable();
                $t->string('ip',45)->nullable();
                $t->string('device',16)->nullable();
                $t->string('user_agent',255)->nullable();
                $t->timestamps();
                $t->index(['order_id','created_at']);
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('spk_scans');
        Schema::table('orders', function (Blueprint $t) {
            foreach (['spk_key','spk_print_count'] as $c)
                if (Schema::hasColumn('orders',$c)) $t->dropColumn($c);
        });
    }
};
