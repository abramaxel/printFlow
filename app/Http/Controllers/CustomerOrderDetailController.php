<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\InvoiceLines;
use Illuminate\Support\Facades\{DB,Schema};
use Carbon\Carbon;

class CustomerOrderDetailController extends Controller
{
    public function show(Invoice $invoice)
    {
        $order = $invoice->order;
        abort_unless($order && (int)$order->user_id === (int)auth()->id(), 403, 'Ini bukan pesanan Anda.');
        $b = InvoiceLines::build($order);
        $total=(float)$invoice->total_amount; $paid=(float)$invoice->total_paid; $sisa=max(0,$total-$paid);
        $pays = Schema::hasTable('payments')
            ? DB::table('payments')->where('invoice_id',$invoice->id)->orderByDesc('id')->get()->map(fn($p)=>[
                'date'=>$p->created_at?Carbon::parse($p->created_at)->format('d M Y, H:i'):'-',
                'method'=>(string)($p->payment_method ?? $p->method ?? 'transfer'),
                'amount'=>(float)$p->amount,'status'=>(string)$p->status,
              ])->all() : [];
        $g = $this->payGuide($invoice, $order);
        return view('customer.detail', array_merge($g, [
            'invoice'=>$invoice,'order'=>$order,'lines'=>$b['lines'],
            'subtotal'=>(float)($invoice->subtotal ?? $b['subtotal']),
            'ongkir'=>(float)($invoice->shipping_cost ?? 0),
            'diskon'=>(float)($invoice->discount ?? $b['discount']),
            'total'=>$total,'paid'=>$paid,'sisa'=>$sisa,
            'state'=>$sisa<=0?'LUNAS':($paid>0?'SEBAGIAN':'BELUM LUNAS'),
            'pays'=>$pays,
            'pdfUrl'=>route('customer.invoices.pdf',$invoice->id),
            'dlUrl'=>route('customer.invoices.download',$invoice->id),
            'backUrl'=>route('customer.dashboard'),
        ], $g));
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
