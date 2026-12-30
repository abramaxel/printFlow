<?php
namespace App\Observers;

use App\Models\Order;
use Illuminate\Support\Facades\{DB, Schema};

class OrderObserver
{
    public function created(Order $o): void
    {
        try {
            $uid  = auth()->id();
            $role = (string) (auth()->user()->role ?? '');
            $internal = in_array($role, ['owner','super_admin','admin','cs'], true);
            $oc = Schema::getColumnListing('orders');

            $fill = [];
            if (in_array('received_at',$oc,true) && !$o->received_at)
                $fill['received_at'] = $o->created_at ?? now();
            if (in_array('received_by',$oc,true) && !$o->received_by && $uid)
                $fill['received_by'] = $uid;
            if (in_array('received_channel',$oc,true) && !$o->received_channel)
                $fill['received_channel'] = $internal ? 'staf' : ($uid ? 'portal' : 'sistem');
            if ($fill) DB::table('orders')->where('id',$o->id)->update($fill);

            if (!Schema::hasTable('order_histories')) return;
            $cols = Schema::getColumnListing('order_histories');
            $note = 'Pesanan diterima' . ($internal ? ' oleh staf ('.$role.')' : ($uid ? ' via portal pelanggan' : ' oleh sistem')) . '.';
            $map = [
                'order_id' => $o->id, 'user_id' => $uid, 'changed_by' => $uid,
                'actor_role' => $role ?: 'system',
                'old_status' => null, 'new_status' => $o->status, 'to_status' => $o->status, 'status' => $o->status,
                'notes' => $note, 'note' => $note, 'description' => $note,
                'created_at' => now(), 'updated_at' => now(),
            ];
            $row = [];
            foreach ($map as $k=>$v) if (in_array($k,$cols,true) && !is_null($v)) $row[$k] = $v;
            if (isset($row['order_id'])) DB::table('order_histories')->insert($row);
        } catch (\Throwable $e) {
            report($e);   // jejak gagal != pesanan gagal
        }
    }
}
