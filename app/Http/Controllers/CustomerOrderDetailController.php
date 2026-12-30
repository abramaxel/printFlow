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
        return view('customer.detail', [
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
        ]);
    }
}
