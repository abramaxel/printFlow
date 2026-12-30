<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration {
    public function up(): void {
        Schema::table('spk_scans', function (Blueprint $t) {
            if (!Schema::hasColumn('spk_scans','production_batch_id')) $t->unsignedBigInteger('production_batch_id')->nullable()->index();
            if (!Schema::hasColumn('spk_scans','qc_cycle'))            $t->unsignedSmallInteger('qc_cycle')->nullable();
            if (!Schema::hasColumn('spk_scans','actor_role'))          $t->string('actor_role',32)->nullable();
        });
        foreach (DB::table('spk_scans')->whereNull('actor_role')->get(['id','user_id']) as $s) {
            $role = $s->user_id ? DB::table('users')->where('id',$s->user_id)->value('role') : null;
            DB::table('spk_scans')->where('id',$s->id)->update(['actor_role' => $role]);
        }
    }
    public function down(): void {
        Schema::table('spk_scans', function (Blueprint $t) {
            foreach (['production_batch_id','qc_cycle','actor_role'] as $c)
                if (Schema::hasColumn('spk_scans',$c)) $t->dropColumn($c);
        });
    }
};
