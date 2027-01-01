<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\InvoiceLines;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Carbon\Carbon;

class PaymentLinkController extends Controller
{
    private function find(string $token): Invoice
    {
        $inv = Invoice::where('payment_token',$token)->first();
        abort_unless($inv, 404, 'Tautan tidak ditemukan / kedaluwarsa.');
        return $inv;
    }
    private function data(Invoice $inv): array
    {
        $order=$inv->order; abort_unless($order,404);
        $b=InvoiceLines::build($order);
        $total=(float)$inv->total_amount; $paid=(float)$inv->total_paid; $sisa=max(0,$total-$paid);
        $pays = Schema::hasTable('payments')
          ? DB::table('payments')->where('invoice_id',$inv->id)->orderByDesc('id')->get()->map(fn($p)=>[
              'date'=>$p->created_at?Carbon::parse($p->created_at)->format('d M Y, H:i'):'-',
              'method'=>(string)($p->payment_method ?? $p->method ?? 'transfer'),
              'amount'=>(float)$p->amount,'status'=>(string)$p->status])->all() : [];
        return ['invoice'=>$inv,'order'=>$order,'lines'=>$b['lines'],
          'subtotal'=>(float)($inv->subtotal ?? $b['subtotal']),'ongkir'=>(float)($inv->shipping_cost ?? 0),
          'diskon'=>(float)($inv->discount ?? $b['discount']),'total'=>$total,'paid'=>$paid,'sisa'=>$sisa,
          'state'=>$sisa<=0?'LUNAS':($paid>0?'SEBAGIAN':'BELUM LUNAS'),'pays'=>$pays,
          'isCash'=>(string)($inv->payment_method ?? 'transfer')==='cash'];
    }
    public function show(string $token){ $d=$this->data($this->find($token)); return view('payment.link', array_merge($d, $this->payGuide($d['invoice'],$d['order']))); }
    public function submit(Request $request, string $token)
    {
        $inv=$this->find($token);
        $request->validate(['amount'=>'required|numeric|min:1','proof'=>'required|file|mimes:jpg,jpeg,png,pdf|max:5120']);
        $amt=(float)$request->amount; $sisa=max(0,(float)$inv->total_amount-(float)$inv->total_paid);
        if ($amt>$sisa+0.001) return back()->with('pay_err','Nominal melebihi sisa tagihan.');
        $path=$request->file('proof')->store('receipts','public');
        if (Schema::hasTable('payments')) {
            $cols=Schema::getColumnListing('payments');
            $map=['invoice_id'=>$inv->id,'order_id'=>$inv->order_id,'user_id'=>$inv->order->user_id,
              'amount'=>$amt,'payment_method'=>'transfer','method'=>'transfer','proof_file'=>$path,'proof_path'=>$path,
              'status'=>'pending','created_at'=>now(),'updated_at'=>now()];
            $row=[]; foreach($map as $k=>$v) if(in_array($k,$cols,true)) $row[$k]=$v;
            DB::table('payments')->insert($row);
        }
        return back()->with('pay_ok','Bukti terkirim. Menunggu verifikasi admin.');
    }
    private function payGuide(\App\Models\Invoice $inv, \App\Models\Order $order): array
    {
        $all = [];
        try { if (class_exists(\App\Support\ShopSettings::class)) $all = (array) \App\Support\ShopSettings::all(); } catch (\Throwable $e) {}
        if (!$all) { try { if (\Illuminate\Support\Facades\Schema::hasTable('shop_settings')) $all = (array) \Illuminate\Support\Facades\DB::table('shop_settings')->first(); } catch (\Throwable $e) {} }
        $pick = function (array $keys) use ($all) { foreach ($keys as $k) if (!empty($all[$k])) return (string) $all[$k]; return null; };
        $bankNum = $pick(['bank_account','shop_account','account_number','rekening','bank_number','shop_rekening']);
        $bank = $bankNum ? [
            'name'   => $pick(['bank_name','shop_bank','bank']) ?? 'Bank',
            'number' => $bankNum,
            'holder' => $pick(['bank_holder','account_holder','shop_holder','bank_owner']) ?? 'Murni Jaya',
        ] : null;
        $wa = $pick(['whatsapp','shop_whatsapp','shop_phone','phone']) ?? (string) config('app.brand.phone', '6281234567890');
        $scheme = (string) ($inv->payment_scheme ?? 'full');
        $dp = null;
        foreach (['dp_amount','down_payment','dp_nominal'] as $k) if (isset($inv->{$k}) && (float)$inv->{$k} > 0) { $dp = (float) $inv->{$k}; break; }
        return ['bank'=>$bank,'wa'=>$wa,'scheme'=>$scheme,'dp'=>$dp,'method'=>(string)($inv->payment_method ?? 'transfer')];
    }
}
