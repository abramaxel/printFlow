<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders','received_by'))      $t->unsignedBigInteger('received_by')->nullable()->index();
            if (!Schema::hasColumn('orders','received_channel')) $t->string('received_channel',24)->nullable();
            if (!Schema::hasColumn('orders','received_at'))      $t->timestamp('received_at')->nullable();
        });
        Schema::table('invoices', function (Blueprint $t) {
            if (!Schema::hasColumn('invoices','issued_by')) $t->unsignedBigInteger('issued_by')->nullable()->index();
            if (!Schema::hasColumn('invoices','issued_at')) $t->timestamp('issued_at')->nullable();
        });

        DB::table('orders')->whereNull('received_at')->update(['received_at' => DB::raw('created_at')]);

        if (!Schema::hasTable('order_histories')) return;
        $hc        = Schema::getColumnListing('order_histories');
        $noteCols  = array_values(array_intersect(['notes','note','description'], $hc));
        $actorCols = array_values(array_intersect(['user_id','changed_by'], $hc));
        if (!$noteCols || !$actorCols) return;

        foreach (DB::table('invoices')->whereNull('issued_by')->get(['id','order_id','created_at']) as $inv) {
            $h = DB::table('order_histories')->where('order_id', $inv->order_id)
                ->where(function ($q) use ($noteCols) {
                    foreach ($noteCols as $c) $q->orWhere($c, 'like', '%Invoice diterbitkan%');
                })->orderBy('id')->first();
            if (!$h) continue;

            $uid = null;
            foreach ($actorCols as $c) if (!empty($h->{$c})) { $uid = $h->{$c}; break; }

            DB::table('invoices')->where('id', $inv->id)->update([
                'issued_by' => $uid,
                'issued_at' => $h->created_at ?? $inv->created_at,
            ]);
        }
    }

    public function down(): void {
        Schema::table('orders', function (Blueprint $t) {
            foreach (['received_by','received_channel','received_at'] as $c)
                if (Schema::hasColumn('orders',$c)) $t->dropColumn($c);
        });
        Schema::table('invoices', function (Blueprint $t) {
            foreach (['issued_by','issued_at'] as $c)
                if (Schema::hasColumn('invoices',$c)) $t->dropColumn($c);
        });
    }
};
