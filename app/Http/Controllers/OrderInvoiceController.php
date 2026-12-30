<?php
namespace App\Http\Controllers;

use App\Models\{Invoice, Order};
use App\Support\{InvoiceLines, Watermark};
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB, Schema};

class OrderInvoiceController extends Controller
{
    public function show(Invoice $invoice)
    {
        $role = (string) (auth()->user()->role ?? '');
        abort_unless(in_array($role, ['admin','super_admin','owner','cs','finance','produksi','production'], true), 403);

        $order = Order::with(['items.service','items.material','items.size','user'])->find($invoice->order_id);
        abort_unless($order, 404);
        $number = (string) ($invoice->invoice_number ?: $order->invoice_number);

        $b = InvoiceLines::build($order);
        $total = (float) $invoice->total_amount;

        // uang nyata: jumlah pembayaran terverifikasi bila ada; else total_paid
        $paid = (float) $invoice->total_paid;
        if (Schema::hasTable('payments')
            && in_array('invoice_id', Schema::getColumnListing('payments'), true)
            && DB::table('payments')->where('invoice_id', $invoice->id)->exists()) {
            $paid = (float) DB::table('payments')->where('invoice_id', $invoice->id)
                ->where('status', 'verified')->sum('amount');
        }
        $sisa = max(0, round($total - $paid, 2));
        $state = (string) $invoice->status === 'cancelled' ? 'BATAL'
            : ($sisa <= 0 ? 'LUNAS' : ($paid > 0 ? 'SEBAGIAN' : 'BELUM LUNAS'));

        $rgb = match ($state) {
            'LUNAS'     => [22, 163, 74],
            'SEBAGIAN'  => [217, 119, 6],
            'BATAL'     => [107, 114, 128],
            default     => [220, 38, 38],
        };
        $wmBin = Watermark::png($state, $rgb);

        $shop = [
            'name' => 'Murni Jaya',
            'address' => 'Jl. Waru No. 22C, Rawamangun, Pulogadung, Jakarta Timur',
            'phone' => 'WA: 6281234567890',
            'hours' => 'Senin-Sabtu, 08.00-17.00',
            'footer' => 'Terima kasih telah mempercayakan cetak Anda kepada Murni Jaya.',
        ];
        if (Schema::hasTable('shop_settings')) {
            $row = DB::table('shop_settings')->first();
            if ($row) foreach (['shop_name'=>'name','shop_address'=>'address','shop_phone'=>'phone','shop_hours'=>'hours','invoice_footer'=>'footer'] as $k=>$v)
                if (!empty($row->{$k})) $shop[$v] = (string) $row->{$k};
        }

        $pays = Schema::hasTable('payments')
            ? DB::table('payments')->where('invoice_id', $invoice->id)->where('status','verified')->orderBy('created_at')->get()
                ->map(fn ($p) => [
                    'date' => $p->created_at ? Carbon::parse($p->created_at)->format('d M Y, H:i') : '-',
                    'method' => (string) ($p->payment_method ?? $p->method ?? 'transfer'),
                    'amount' => (float) $p->amount,
                ])->all()
            : [];

        $pdf = Pdf::loadView('pdf.invoice-admin', [
            'invoice' => $invoice, 'order' => $order, 'number' => $number,
            'issuerName' => \App\Models\User::find($invoice->issued_by)?->name ?? 'Tidak tercatat',
            'issuedAtStr' => $invoice->issued_at ? Carbon::parse($invoice->issued_at)->format('d M Y, H:i') : optional($invoice->created_at)->format('d M Y, H:i'),
            'receiverName' => \App\Models\User::find($order->received_by)?->name
                ?? (($order->received_channel ?? null) === 'portal' ? 'Pelanggan (mandiri)' : 'Tidak tercatat (pesanan lama)'),
            'receivedAtStr' => $order->received_at ? Carbon::parse($order->received_at)->format('d M Y, H:i') : optional($order->created_at)->format('d M Y, H:i'),
            'lines' => $b['lines'], 'shop' => $shop, 'pays' => $pays,
            'subtotal' => (float) ($invoice->subtotal ?? $b['subtotal']),
            'ongkir' => (float) ($invoice->shipping_cost ?? 0),
            'diskon' => (float) ($invoice->discount ?? $b['discount']),
            'total' => $total, 'paid' => $paid, 'sisa' => $sisa, 'state' => $state,
            'wm' => $wmBin ? base64_encode($wmBin) : null,
            'metode' => (string) ($invoice->payment_method ?? 'transfer') === 'cash' ? 'Tunai' : 'Transfer Bank',
            'skema' => (string) ($invoice->payment_scheme ?? 'full') === 'installment' ? 'Cicilan / DP' : 'Langsung Lunas',
        ])->setPaper('a4', 'portrait');

        $resp = $pdf->stream('Invoice-' . $number . '.pdf');
        $resp->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        return $resp;
    }
}
