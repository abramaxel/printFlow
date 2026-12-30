<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SpkController extends Controller
{
    private function col(array $cols, array $cands): ?string
    {
        foreach ($cands as $c) if (in_array($c, $cols, true)) return $c;
        return null;
    }

    public function show(Order $order)
    {
        $role = (string) (auth()->user()->role ?? '');
        abort_unless(in_array($role, ['owner','super_admin','admin','produksi','production','cs'], true), 403);
        abort_unless($order->spk_number, 404, 'SPK belum terbit. Konfirmasi ambil bahan terlebih dahulu.');

        $order->load(['items.service', 'items.material', 'items.size', 'user', 'assignedTo']);

        $dt  = fn ($v) => $v ? Carbon::parse($v)->format('d/m/Y H:i') : null;
        $d   = fn ($v) => $v ? Carbon::parse($v)->format('d/m/Y') : null;
        $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.') ?: '0';

        $ic = Schema::hasTable('order_items') ? Schema::getColumnListing('order_items') : [];
        $cW = $this->col($ic, ['width_cm', 'width']);
        $cH = $this->col($ic, ['height_cm', 'height']);
        $cA = $this->col($ic, ['area_m2', 'area']);
        $cS = $this->col($ic, ['duration_multiplier', 'sla_multiplier']);
        $cN = $this->col($ic, ['duration_name', 'sla_name']);
        $cD = $this->col($ic, ['duration_days', 'sla_days']);

        $itemIds = $order->items->pluck('id')->all();
        $batches = collect(); $reqs = collect(); $issues = collect(); $mats = collect(); $mbs = collect();

        if ($itemIds && Schema::hasTable('production_batches')) {
            $batches = DB::table('production_batches')->whereIn('order_item_id', $itemIds)->where('status', '!=', 'cancelled')->get();
        }
        $batchIds = $batches->pluck('id')->all();
        if ($batchIds && Schema::hasTable('batch_material_requirements')) {
            $reqs = DB::table('batch_material_requirements')->whereIn('production_batch_id', $batchIds)->get();
        }
        if ($batchIds && Schema::hasTable('batch_material_issues')) {
            $issues = DB::table('batch_material_issues')->whereIn('production_batch_id', $batchIds)->get();
        }
        $matIds = $reqs->pluck('material_id')->merge($issues->pluck('material_id'))->filter()->unique()->values()->all();
        if ($matIds && Schema::hasTable('materials')) {
            $mats = DB::table('materials')->whereIn('id', $matIds)->get()->keyBy('id');
        }
        $mbIds = $issues->pluck('material_batch_id')->filter()->unique()->values()->all();
        if ($mbIds && Schema::hasTable('material_batches')) {
            $mbs = DB::table('material_batches')->whereIn('id', $mbIds)->get()->keyBy('id');
        }

        $materials = [];
        foreach ($reqs as $r) {
            $mid = (int) $r->material_id;
            $m = $mats[$mid] ?? null;
            $materials[$mid] ??= ['name' => $m->name ?? ('Bahan #' . $mid), 'unit' => $m->unit ?? 'm2', 'need' => 0.0, 'taken' => 0.0, 'src' => []];
            $materials[$mid]['need'] += (float) $r->gross_after_rounding;
        }
        foreach ($issues as $i) {
            $mid = (int) $i->material_id;
            $m = $mats[$mid] ?? null;
            $materials[$mid] ??= ['name' => $m->name ?? ('Bahan #' . $mid), 'unit' => $m->unit ?? 'm2', 'need' => 0.0, 'taken' => 0.0, 'src' => []];
            $materials[$mid]['taken'] += (float) $i->quantity;
            $bn = $i->material_batch_id ? ($mbs[$i->material_batch_id]->batch_number ?? null) : null;
            if ($bn) $materials[$mid]['src'][$bn] = ($materials[$mid]['src'][$bn] ?? 0) + (float) $i->quantity;
        }
        $materialRows = [];
        foreach ($materials as $m) {
            $src = [];
            foreach ($m['src'] as $bn => $q) $src[] = $bn . ' (' . $num($q) . ')';
            $materialRows[] = [
                'name' => $m['name'], 'unit' => $m['unit'],
                'need' => $num($m['need']), 'taken' => $num($m['taken']),
                'rest' => $num(max(0, $m['need'] - $m['taken'])),
                'src'  => $src ? implode(', ', $src) : '—',
                'done' => $m['taken'] + 0.0001 >= $m['need'],
            ];
        }

        $items = [];
        $totalQty = 0;
        foreach ($order->items as $it) {
            $w = $cW ? (float) ($it->{$cW} ?? 0) : 0;
            $h = $cH ? (float) ($it->{$cH} ?? 0) : 0;
            $area = $cA ? (float) ($it->{$cA} ?? 0) : 0;
            $qty = (int) ($it->quantity ?? 1);
            $totalQty += $qty;
            $mult = $cS ? (float) ($it->{$cS} ?? 1) : 1;
            $items[] = [
                'service'  => $it->service->name ?? 'Layanan dihapus',
                'material' => $it->material->name ?? '—',
                'qty'      => $qty,
                'size'     => $it->size->name ?? 'Custom',
                'dim'      => ($w > 0 && $h > 0) ? ($num($w) . ' × ' . $num($h) . ' cm') : '—',
                'area'     => $area > 0 ? $num($area) . ' m²' : '—',
                'total_area' => $area > 0 ? $num($area * $qty) . ' m²' : '—',
                'sla'      => ($cN ? ($it->{$cN} ?? 'Normal') : 'Normal') . ($mult > 1 ? ' (×' . $num($mult) . ')' : ''),
                'sla_days' => $cD ? (int) ($it->{$cD} ?? 0) : 0,
                'notes'    => (string) ($it->notes ?? ''),
                'design'   => ((string) ($it->design_option ?? 'upload')) === 'service' ? 'Jasa desain' : 'File pelanggan',
            ];
        }

        $deadlineRaw = $order->deadline_date ?: ($batches->pluck('needed_by_date')->filter()->sort()->first());
        $daysLeft = $deadlineRaw ? (int) now()->startOfDay()->diffInDays(Carbon::parse($deadlineRaw)->startOfDay(), false) : null;

        $issuedAt  = $order->assigned_at ?: $order->spk_printed_at;
        $worker    = $order->assignedTo;
        $shipLabel = match ((string) ($order->shipping_method ?? 'pickup')) {
            'pickup' => 'Ambil di Toko', 'instant' => 'Kurir Instan', default => 'Kurir Reguler',
        };

        $payload = implode("\n", array_filter([
            'SPK: ' . $order->spk_number,
            'Invoice: ' . $order->invoice_number,
            'Pelanggan: ' . ($order->user->name ?? '-'),
            'Dikerjakan: ' . ($worker->name ?? '-') . ' (' . ($worker->role ?? '-') . ')',
            'Terbit: ' . ($dt($issuedAt) ?? '-'),
            'Deadline: ' . ($d($deadlineRaw) ?? 'tanpa deadline'),
            'Total qty: ' . $totalQty,
            'Bahan: ' . implode('; ', array_map(fn ($r) => $r['name'] . ' ' . $r['taken'] . ' ' . $r['unit'], $materialRows)),
            'Verifikasi: ' . route('admin.spk', $order->id),
        ]));

                // spk-scan-link: QR memuat tautan pendek berkunci, bukan salinan teks
        if (!$order->spk_key) {
            $order->forceFill(['spk_key' => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(20))])->save();
        }
        $scanUrl = route('spk.scan', $order->spk_key);
        $payload = $scanUrl;
        $codeImg = null; $codeKind = 'qr';
        $png = \App\Services\QrRenderer::png($payload);
        if ($png) $codeImg = base64_encode($png);
        if (!$codeImg) {
            $codeKind = 'barcode';
            $png = (new \Picqer\Barcode\BarcodeGeneratorPNG())->getBarcode($order->spk_number, \Picqer\Barcode\BarcodeGeneratorPNG::TYPE_CODE_128, 2, 60);
            $codeImg = base64_encode($png);
        }

        // spk-atomic-print: naikkan atomik di DB, baca ulang, hindari nilai basi
        \Illuminate\Support\Facades\DB::table('orders')->where('id', $order->id)->increment('spk_print_count');
        $printCount = (int) \Illuminate\Support\Facades\DB::table('orders')->where('id', $order->id)->value('spk_print_count');
        $order->forceFill(['spk_printed_at' => now(), 'spk_print_count' => $printCount])->save();

        $pdf = Pdf::loadView('pdf.spk', [
            'order' => $order,
            'items' => $items,
            'materialRows' => $materialRows,
            'totalQty' => $totalQty,
            'codeImg' => $codeImg,
            'codeKind' => $codeKind,
            'issuedAt' => $dt($issuedAt) ?? '—',
            'printedAt' => $dt(now()),
            'deadline' => $d($deadlineRaw),
            'daysLeft' => $daysLeft,
            'workerName' => $worker->name ?? '—',
            'workerRole' => strtoupper((string) ($worker->role ?? '—')),
            'customer' => $order->user->name ?? '—',
            'customerPhone' => $order->user->phone ?? ($order->whatsapp ?? '—'),
            'shipLabel' => $shipLabel,
            'address' => (string) ($order->shipping_address ?? ''),
            'priority' => strtoupper((string) ($order->priority ?? 'NORMAL')),
            'batchCodes' => $batches->pluck('batch_number')->implode(', ') ?: '—',
            'orderNotes' => (string) ($order->notes ?? ''),
        ])->setPaper('a5', 'portrait');
        $resp = $pdf->stream('SPK-' . $order->spk_number . '.pdf');
        $resp->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $resp->headers->set('Pragma', 'no-cache');
        $resp->headers->set('Expires', '0');
        return $resp;
    }
}
