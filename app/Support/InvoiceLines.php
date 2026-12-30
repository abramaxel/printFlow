<?php
namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Schema;

class InvoiceLines
{
    public static function build(Order $order): array
    {
        $order->loadMissing(['items.service','items.material','items.size','user']);
        $cols = Schema::hasTable('order_items') ? Schema::getColumnListing('order_items') : [];
        $col = function (array $c) use ($cols) { foreach ($c as $x) if (in_array($x,$cols,true)) return $x; return null; };
        $cUnit=$col(['unit_price','price','master_price','price_per_m2']);
        $cDisc=$col(['discount_amount','discount']);
        $cSub =$col(['final_subtotal','total','subtotal']);
        $cArea=$col(['area_m2','area']);
        $cW=$col(['width_cm','width']); $cH=$col(['height_cm','height']);
        $cDN=$col(['duration_name','sla_name']); $cDD=$col(['duration_days','sla_days']);

        $lines=[]; $sub=0.0; $disc=0.0;
        foreach ($order->items as $it) {
            $qty=(int)($it->quantity ?? 1);
            $s=(float)($cSub?$it->{$cSub}:0);
            $d=(float)($cDisc?$it->{$cDisc}:0);
            $u=(float)($cUnit?$it->{$cUnit}:0);
            if ($u<=0 && $qty>0) $u=round($s/$qty,2);
            $sub+=$s; $disc+=$d;
            $w=$cW?(float)$it->{$cW}:0; $h=$cH?(float)$it->{$cH}:0;
            $areaStr = $cArea ? number_format((float)$it->{$cArea},2).' m²' : '—';
            $slaStr  = ($cDN?(string)($it->{$cDN} ?? 'Normal'):'Normal').' ('.(int)($cDD?$it->{$cDD}:0).' hari)';
            $lines[]=[
                'service'=>$it->service->name ?? 'Layanan',
                'material'=>$it->material->name ?? '—',
                'size'=>$it->size->name ?? 'Custom',
                'dim'=>($w>0&&$h>0)?rtrim(rtrim(number_format($w,1,'.',''),'0'),'.').'×'.rtrim(rtrim(number_format($h,1,'.',''),'0'),'.').' cm':'—',
                'area'=>$areaStr,
                'qty'=>$qty,
                'sla'=>$slaStr,
                'dur'=>$slaStr,                 // alias utk blade PDF
                'luasqty'=>$areaStr.' / '.$qty, // alias utk blade PDF
                'unit'=>$u,'disc'=>$d,'sub'=>$s,
                'notes'=>(string)($it->notes ?? ''),
            ];
        }
        return ['lines'=>$lines,'subtotal'=>$sub,'discount'=>$disc];
    }
}
