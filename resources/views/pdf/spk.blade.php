<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:10mm} body{font-family:DejaVu Sans,sans-serif;font-size:9pt;color:#111}
h1{font-size:13pt;margin:0} .head{border-bottom:2px solid #0b3d2e;padding-bottom:6px;margin-bottom:8px}
.muted{color:#666} table{width:100%;border-collapse:collapse} td,th{padding:3px 4px;vertical-align:top}
.box{border:1px solid #ccc;border-radius:4px;padding:6px;margin:6px 0}
.items th{background:#0b3d2e;color:#fff;text-align:left} .items td{border-bottom:1px solid #ddd}
.bc{text-align:center;margin:6px 0} .sign{margin-top:14px} .sign td{height:44px;border-top:1px solid #999;text-align:center;font-size:8pt}
</style></head><body>
<div class="head"><table><tr>
<td><h1>MURNI JAYA</h1><div class="muted">Surat Perintah Kerja (SPK)</div></td>
<td style="text-align:right"><h1>{{ $order->spk_number }}</h1><div class="muted">Invoice {{ $order->invoice_number }}</div></td>
</tr></table></div>
<div class="bc"><img src="data:image/png;base64,{{ $barcode }}" style="height:52px"><div class="muted">{{ $order->spk_number }}</div></div>
<div class="box"><table>
<tr><td class="muted">Pelanggan</td><td>{{ $order->user->name ?? '-' }}</td><td class="muted">Dikerjakan oleh</td><td><b>{{ $order->assignedTo->name ?? '-' }}</b></td></tr>
<tr><td class="muted">Mulai produksi</td><td>{{ optional($order->assigned_at)->format('d/m/Y H:i') }}</td><td class="muted">Deadline</td><td>{{ optional($order->deadline_date)->format('d/m/Y') }}</td></tr>
</table></div>
<table class="items"><tr><th>Layanan</th><th>Qty</th><th>Dimensi</th></tr>
@foreach($order->items as $it)<tr><td>{{ $it->service->name ?? '-' }}</td><td>{{ $it->quantity }}</td><td>{{ $it->width_cm ?? '-' }}×{{ $it->height_cm ?? '-' }} cm</td></tr>@endforeach
</table>
<div class="box muted">Catatan: {{ $order->notes ?: '-' }}</div>
<table class="sign"><tr><td>Produksi</td><td>QC</td><td>Gudang</td></tr></table>
</body></html>
