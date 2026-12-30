<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('payments')) return;
        Schema::table('payments', function (Blueprint $t) {
            if (!Schema::hasColumn('payments','verified_by')) $t->unsignedBigInteger('verified_by')->nullable()->index();
        });
        if (!Schema::hasTable('order_histories') || !Schema::hasTable('invoices')) return;
        $hc = Schema::getColumnListing('order_histories');
        $noteCols  = array_values(array_intersect(['notes','note','description'],$hc));
        $actorCols = array_values(array_intersect(['user_id','changed_by'],$hc));
        if (!$noteCols || !$actorCols) return;

        foreach (DB::table('payments')->where('status','verified')->whereNull('verified_by')->get(['id','invoice_id']) as $p) {
            $inv = DB::table('invoices')->where('id',$p->invoice_id)->first(['order_id']);
            if (!$inv) continue;
            $h = DB::table('order_histories')->where('order_id',$inv->order_id)
                ->where(function ($q) use ($noteCols) {
                    foreach ($noteCols as $c) $q->orWhere($c,'like','%diverifikasi%')->orWhere($c,'like','%lunas%');
                })->orderBy('id')->first();
            if (!$h) continue;
            $uid = null; foreach ($actorCols as $c) if (!empty($h->{$c})) { $uid = $h->{$c}; break; }
            if ($uid) DB::table('payments')->where('id',$p->id)->update(['verified_by'=>$uid]);
        }
    }
    public function down(): void {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments','verified_by'))
            Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('verified_by'));
    }
};
