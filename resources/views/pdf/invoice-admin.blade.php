<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:14mm} body{font-family:DejaVu Sans,sans-serif;font-size:10pt;color:#111}
h1{font-size:16pt;margin:0} .muted{color:#666} table{width:100%;border-collapse:collapse}
td,th{padding:4px 6px;vertical-align:top} .head{border-bottom:2px solid #0b3d2e;padding-bottom:8px;margin-bottom:10px}
.items th{background:#0b3d2e;color:#fff;text-align:left} .items td{border-bottom:1px solid #ddd}
.tot td{border:none} .grand{border-top:2px solid #0b3d2e;font-weight:bold;font-size:12pt}
</style></head><body>
<div class="head"><table><tr>
<td><h1>MURNI JAYA</h1><div class="muted">Invoice Pelanggan</div></td>
<td style="text-align:right"><h1>{{ $invoice->invoice_number }}</h1><div class="muted">{{ optional($invoice->created_at)->format('d/m/Y') }}</div></td>
</tr></table></div>
<table><tr><td class="muted">Pelanggan</td><td><b>{{ $order->user->name ?? '-' }}</b></td>
<td class="muted">Status</td><td>{{ $invoice->status }}</td></tr></table>
<table class="items" style="margin-top:8px"><tr><th>Layanan</th><th>Qty</th><th class="text-right">Subtotal</th></tr>
@foreach($order->items as $it)
<tr><td>{{ $it->service->name ?? '-' }}</td><td>{{ $it->quantity }}</td>
<td style="text-align:right">{{ number_format($it->final_subtotal ?? $it->total ?? 0,0,',','.') }}</td></tr>
@endforeach</table>
<table class="tot" style="margin-top:8px">
<tr><td style="text-align:right">Ongkir</td><td style="text-align:right;width:32mm">{{ number_format($invoice->shipping_cost ?? 0,0,',','.') }}</td></tr>
<tr><td style="text-align:right">Dibayar</td><td style="text-align:right">{{ number_format($invoice->total_paid ?? 0,0,',','.') }}</td></tr>
<tr><td style="text-align:right" class="grand">TOTAL</td><td style="text-align:right" class="grand">{{ number_format($invoice->total_amount,0,',','.') }}</td></tr>
</table>
<p class="muted" style="margin-top:14px">Terima kasih. Dokumen ini sah sebagai bukti pesanan.</p>
</body></html>
