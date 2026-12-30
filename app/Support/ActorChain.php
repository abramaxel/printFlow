<?php
namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\{DB, Schema};
use Carbon\Carbon;

class ActorChain
{
    public static function for(Order $o): array
    {
        $names = [];
        $name = function ($id) use (&$names) {
            if (!$id) return null;
            if (!array_key_exists($id,$names)) $names[$id] = DB::table('users')->where('id',$id)->value('name');
            return $names[$id];
        };
        $at = fn ($v) => $v ? Carbon::parse($v)->format('d/m/Y H:i') : '—';
        $num = fn ($v) => rtrim(rtrim(number_format((float)$v,4,'.',''),'0'),'.') ?: '0';
        $rows = [];

        // 1. penerimaan pesanan
        $hasRecv = Schema::hasColumn('orders','received_by');
        $recvBy  = $hasRecv ? $o->received_by : null;
        $chan    = Schema::hasColumn('orders','received_channel') ? (string) $o->received_channel : null;
        $chanLabel = ['staf'=>'Input staf','portal'=>'Portal pelanggan','sistem'=>'Sistem'][$chan] ?? '—';
        $rows[] = [
            'label' => 'Pesanan diterima',
            'who'   => $name($recvBy) ?? ($chan === 'portal' ? 'Pelanggan (mandiri)' : 'Tidak tercatat (pesanan lama)'),
            'at'    => $at(Schema::hasColumn('orders','received_at') ? ($o->received_at ?? $o->created_at) : $o->created_at),
            'note'  => 'Kanal: '.$chanLabel,
        ];

        // 2. penerbitan invoice
        $inv = $o->invoice;
        if ($inv) {
            $by = Schema::hasColumn('invoices','issued_by') ? $inv->issued_by : null;
            $rows[] = [
                'label' => 'Invoice diterbitkan',
                'who'   => $name($by) ?? 'Tidak tercatat',
                'at'    => $at(Schema::hasColumn('invoices','issued_at') ? ($inv->issued_at ?? $inv->created_at) : $inv->created_at),
                'note'  => 'Total Rp '.number_format((float)$inv->total_amount,0,',','.'),
            ];

            // 3. verifikasi pembayaran
            if (Schema::hasTable('payments') && in_array('invoice_id', Schema::getColumnListing('payments'), true)) {
                $pc = Schema::getColumnListing('payments');
                $q = DB::table('payments')->where('invoice_id',$inv->id)->where('status','verified');
                if (in_array('verified_by',$pc,true)) {
                    foreach ($q->get()->groupBy('verified_by') as $uid => $g) {
                        $rows[] = [
                            'label' => 'Pembayaran diverifikasi',
                            'who'   => $name($uid) ?? 'Sistem',
                            'at'    => $at($g->max('verified_at') ?? $g->max('created_at')),
                            'note'  => 'Rp '.number_format((float)$g->sum('amount'),0,',','.').' ('.$g->count().' bukti)',
                        ];
                    }
                }
            }
        }

        $itemIds  = $o->items()->pluck('id')->all();
        $batches  = $itemIds && Schema::hasTable('production_batches')
            ? DB::table('production_batches')->whereIn('order_item_id',$itemIds)->where('status','!=','cancelled')->get()
            : collect();
        $batchIds = $batches->pluck('id')->all();

        // 4. ambil bahan
        if ($batchIds && Schema::hasTable('batch_material_issues')) {
            foreach (DB::table('batch_material_issues')->whereIn('production_batch_id',$batchIds)->get()->groupBy('issued_by') as $uid=>$g) {
                $rows[] = ['label'=>'Bahan diambil (FIFO)','who'=>$name($uid) ?? 'Sistem',
                    'at'=>$at($g->max('issued_at') ?? $g->max('created_at')),
                    'note'=>$num($g->sum('quantity')).' unit bahan dipotong'];
            }
        }

        // 5. sesi kerja (pindai QR)
        if (Schema::hasTable('spk_scans')) {
            foreach (DB::table('spk_scans')->where('order_id',$o->id)->whereIn('action',['start','handover'])->orderBy('id')->get() as $s) {
                $rows[] = ['label'=>$s->action === 'handover' ? 'Serah terima shift' : 'Mulai dikerjakan',
                    'who'=>$name($s->user_id) ?? 'Sistem','at'=>$at($s->created_at),
                    'note'=>$s->note ?: ($s->device ?? '')];
            }
        }

        // 6. QC
        if ($batchIds && Schema::hasTable('qc_inspections')) {
            $qc = Schema::getColumnListing('qc_inspections');
            if (in_array('inspected_by',$qc,true)) {
                foreach (DB::table('qc_inspections')->whereIn('production_batch_id',$batchIds)->orderBy('id')->get() as $q) {
                    $rows[] = ['label'=>'Quality Control',
                        'who'=>$name($q->inspected_by) ?? 'Sistem','at'=>$at($q->created_at),
                        'note'=>'Lulus '.$num($q->passed_quantity ?? 0).' · cacat '.$num($q->defect_quantity ?? 0)];
                }
            }
        }

        // 7. serah terima barang
        if (Schema::hasTable('order_deliveries')) {
            foreach (DB::table('order_deliveries')->where('order_id',$o->id)->orderBy('id')->get() as $d) {
                $rows[] = ['label'=>'Diserahkan / dikirim','who'=>$name($d->recorded_by) ?? 'Sistem',
                    'at'=>$at($d->delivered_at ?? $d->created_at),
                    'note'=>$num($d->delivered_quantity).' unit'.(!empty($d->delivery_code) ? ' · '.$d->delivery_code : '')];
            }
        }

        return $rows;
    }
}
