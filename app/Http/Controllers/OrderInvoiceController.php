<?php
namespace App\Http\Controllers;
use App\Models\{Invoice,Order}; use Barryvdh\DomPDF\Facade\Pdf;
class OrderInvoiceController extends Controller {
    public function show(Invoice $invoice) {
        $role = auth()->user()->role ?? '';
        abort_unless(in_array($role,['admin','super_admin','owner','cs','finance']),403);
        $order = Order::with(['items.service','user'])->find($invoice->order_id);
        abort_unless($order,404);
        return Pdf::loadView('pdf.invoice-admin',['order'=>$order,'invoice'=>$invoice])
            ->setPaper('a4','portrait')->stream('Invoice-'.$invoice->invoice_number.'.pdf');
    }
}
