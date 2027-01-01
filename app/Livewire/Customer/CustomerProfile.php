<?php
namespace App\Livewire\Customer;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\{DB, Schema, Route};
use Carbon\Carbon;

#[Layout('components.layouts.customer')]
#[Title('Profil')]
class CustomerProfile extends Component
{
    public function mount(): void { abort_unless(auth()->check(), 403); }

    public function render()
    {
        $u = auth()->user();

        $ordersDone = 0; $ordersActive = 0; $spend = 0.0;
        if (Schema::hasTable('orders')) {
            $ordersDone   = (int) DB::table('orders')->where('user_id',$u->id)->where('status','completed')->count();
            $ordersActive = (int) DB::table('orders')->where('user_id',$u->id)->whereIn('status',['paid','processing','qc','shipping'])->count();
        }
        if (Schema::hasTable('invoices') && Schema::hasTable('orders')) {
            $spend = (float) DB::table('invoices')->join('orders','orders.id','=','invoices.order_id')
                ->where('orders.user_id',$u->id)->sum('invoices.total_paid');
        }

        $tiers = [
            ['key'=>'silver','label'=>'Silver','sub'=>'Member Baru','icon'=>'star',
             'min_spend'=>0,'min_orders'=>0,'req'=>'Terbuka untuk semua pelanggan',
             'benefits'=>['Portal pesanan & invoice digital 24/7','Riwayat transaksi tersimpan otomatis','Pelacakan progres produksi real-time','Bantuan admin via WhatsApp']],
            ['key'=>'gold','label'=>'Gold','sub'=>'Member Setia','icon'=>'crown',
             'min_spend'=>5000000,'min_orders'=>5,'req'=>'Belanja Rp 5.000.000 atau 5 transaksi selesai',
             'benefits'=>['Semua benefit Silver','Diskon 2% setiap pesanan','Prioritas antrean konfirmasi produksi','Gratis revisi ringan 1x per pesanan']],
            ['key'=>'platinum','label'=>'Platinum','sub'=>'Member Prioritas','icon'=>'gem',
             'min_spend'=>15000000,'min_orders'=>15,'req'=>'Belanja Rp 15.000.000 atau 15 transaksi selesai',
             'benefits'=>['Semua benefit Gold','Diskon 5% setiap pesanan','Slot kilat tanpa antre reguler','Gratis ongkir area Jakarta Timur']],
            ['key'=>'vip','label'=>'VIP','sub'=>'Member Elite','icon'=>'spark',
             'min_spend'=>40000000,'min_orders'=>30,'req'=>'Belanja Rp 40.000.000 atau 30 transaksi selesai',
             'benefits'=>['Semua benefit Platinum','Diskon 8% setiap pesanan','Jalur produksi khusus 24 jam','Termin fleksibel - DP mulai 30%','Gratis antar Jabodetabek']],
        ];

        $cur = 0;
        foreach ($tiers as $i=>$t) if ($t['key'] === strtolower((string)($u->tier ?? 'silver'))) { $cur = $i; break; }
        $next = $tiers[$cur+1] ?? null;

        $pct=100; $remSpend=0.0; $remOrders=0;
        if ($next) {
            $ps = $next['min_spend']>0 ? min(100,(int)floor($spend/$next['min_spend']*100)) : 100;
            $po = $next['min_orders']>0 ? min(100,(int)floor($ordersDone/$next['min_orders']*100)) : 100;
            $pct = max($ps,$po);
            $remSpend = max(0,$next['min_spend']-$spend);
            $remOrders = max(0,$next['min_orders']-$ordersDone);
        }

        $months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        $since = $u->created_at ? Carbon::parse($u->created_at) : now();
        $sinceLabel = $months[(int)$since->format('n')-1].' '.$since->format('Y');
        $cardNo = 'MJ '.$since->format('Y').' '.str_pad((string)$u->id,4,'0',STR_PAD_LEFT);

        return view('livewire.customer.customer-profile', [
            'u'=>$u,'tiers'=>$tiers,'cur'=>$cur,'next'=>$next,'pct'=>$pct,'spend'=>$spend,
            'ordersDone'=>$ordersDone,'ordersActive'=>$ordersActive,'remSpend'=>$remSpend,'remOrders'=>$remOrders,
            'sinceLabel'=>$sinceLabel,'cardNo'=>$cardNo,
            'homeUrl'=>Route::has('customer.dashboard')?route('customer.dashboard'):url('/'),
            'settingsUrl'=>Route::has('customer.settings')?route('customer.settings'):null,
            'historyUrl'=>Route::has('customer.history')?route('customer.history'):null,
        ]);
    }
}
