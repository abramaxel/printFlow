<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderJourney
{
    public const CUSTOMER = 0;
    public const STAFF = 1;
    public const FULL = 2;

    private static ?array $tables = null;
    private static array $cols = [];

    private static function allTables(): array
    {
        if (self::$tables === null) {
            $drv = DB::connection()->getDriverName();
            if ($drv === 'pgsql') $rows = DB::select("select table_name from information_schema.tables where table_schema = 'public'");
            elseif ($drv === 'mysql') $rows = DB::select('show tables');
            else $rows = DB::select("select name as table_name from sqlite_master where type = 'table'");
            self::$tables = array_map(fn ($r) => (string) array_values((array) $r)[0], $rows);
        }
        return self::$tables;
    }
    private static function hasT(string $t): bool { return in_array($t, self::allTables(), true); }
    private static function cols(string $t): array
    {
        if (!isset(self::$cols[$t])) self::$cols[$t] = self::hasT($t) ? Schema::getColumnListing($t) : [];
        return self::$cols[$t];
    }
    private static function hasC(string $t, string $c): bool { return in_array($c, self::cols($t), true); }
    private static function pick(array $cands): ?string
    {
        foreach ($cands as $t) if (self::hasT($t)) return $t;
        return null;
    }

    public static function levelFor(?string $role): int
    {
        $r = strtolower((string) $role);
        if (in_array($r, ['owner', 'super_admin', 'cs', 'admin_cs', 'customer_service', 'admin'], true)) return self::FULL;
        if (in_array($r, ['production', 'produksi', 'admin_produksi', 'warehouse', 'gudang', 'admin_gudang', 'admin_produksi_gudang'], true)) return self::STAFF;
        return self::CUSTOMER;
    }
    public static function labelFor(int $level): string
    {
        if ($level === self::FULL) return 'Admin CS / Owner';
        if ($level === self::STAFF) return 'Admin Produksi & Gudang';
        return 'Pelanggan';
    }

    public static function build(Order $order, int $level): array
    {
        $ev = [];
        $itemIds = $order->items->pluck('id');
        $batches = DB::table('production_batches')->whereIn('order_item_id', $itemIds)->orderBy('id')->get();
        $batchIds = $batches->pluck('id');
        $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
        $pg = DB::connection()->getDriverName() === 'pgsql';
        $tHist = self::pick(['order_status_histories', 'order_histories']);
        $tInc = self::pick(['production_incidents', 'incidents']);
        $tMat = self::pick(['batch_material_issues', 'material_issues']);
        $tIns = self::pick(['qc_inspections']);
        $tDel = self::pick(['order_deliveries']);
        $tOvr = self::pick(['decision_overrides']);

        try {
            if ($tHist && self::hasC($tHist, 'order_id')) {
                foreach (DB::table($tHist)->where('order_id', $order->id)->orderBy('id')->get() as $h) {
                    $to = (string) ($h->new_status ?? $h->to_status ?? $h->status ?? '');
                    $ev[] = ['t' => (string) $h->created_at, 'icon' => self::statusIcon($to), 'tone' => self::statusTone($to), 'title' => self::statusTitle($to), 'detail' => trim((string) ($h->notes ?? $h->note ?? $h->description ?? '')), 'customer' => self::statusCustomer($to), 'min' => self::CUSTOMER, 'badge' => strtoupper($to), 'actor_id' => $h->user_id ?? $h->changed_by ?? null, 'meta' => []];
                }
            }
        } catch (\Throwable $e) {}

        try {
            $miCol = $tMat ? (self::hasC($tMat, 'production_batch_id') ? 'production_batch_id' : (self::hasC($tMat, 'batch_id') ? 'batch_id' : null)) : null;
            if ($tMat && $miCol && $batchIds->count()) {
                foreach (DB::table($tMat)->whereIn($miCol, $batchIds)->orderBy('id')->get() as $mi) {
                    $ev[] = ['t' => (string) $mi->created_at, 'icon' => 'box', 'tone' => 'info', 'title' => 'Bahan diambil dari gudang', 'detail' => 'Batch #' . ($mi->$miCol) . ' · ' . $num($mi->issued_quantity ?? $mi->quantity ?? 0) . ' unit bahan dipotong untuk produksi.', 'customer' => '', 'min' => self::STAFF, 'badge' => 'BAHAN', 'actor_id' => null, 'meta' => []];
                }
            }
        } catch (\Throwable $e) {}

        try {
            if ($tIns) {
                $rows = collect();
                if (self::hasC($tIns, 'production_batch_id') && $batchIds->count()) $rows = DB::table($tIns)->whereIn('production_batch_id', $batchIds)->orderBy('id')->get();
                elseif (self::hasC($tIns, 'order_id')) $rows = DB::table($tIns)->where('order_id', $order->id)->orderBy('id')->get();
                foreach ($rows as $ins) {
                    $def = (float) ($ins->defect_quantity ?? 0);
                    $pas = (float) ($ins->passed_quantity ?? 0);
                    $cyc = (int) ($ins->cycle_number ?? 1);
                    $note = trim((string) ($ins->notes ?? ''));
                    if ($def > 0) $ev[] = ['t' => (string) $ins->created_at, 'icon' => 'undo', 'tone' => 'warning', 'title' => 'QC tidak lolos · cetak ulang', 'detail' => $note !== '' ? $note : 'Sebagian hasil belum memenuhi mutu.', 'customer' => 'Sebagian hasil perlu cetak ulang agar mutu terjaga. Tim produksi mengerjakannya kembali.', 'min' => self::CUSTOMER, 'badge' => 'QC' . $cyc, 'actor_id' => $ins->inspected_by ?? null, 'meta' => ['cacat' => $def, 'lulus' => $pas]];
                    else $ev[] = ['t' => (string) $ins->created_at, 'icon' => 'shield', 'tone' => 'success', 'title' => 'QC lulus', 'detail' => $note !== '' ? $note : 'Seluruh unit diperiksa dan lulus.', 'customer' => 'Hasil cetak Anda lolos pemeriksaan kualitas.', 'min' => self::CUSTOMER, 'badge' => 'QC' . $cyc, 'actor_id' => $ins->inspected_by ?? null, 'meta' => ['lulus' => $pas]];
                }
            }
        } catch (\Throwable $e) {}

        try {
            if ($tInc && self::hasC($tInc, 'order_id')) {
                foreach (DB::table($tInc)->where('order_id', $order->id)->orderBy('id')->get() as $inc) {
                    $ev[] = ['t' => (string) $inc->created_at, 'icon' => 'flag', 'tone' => 'danger', 'title' => 'Kendala dilaporkan', 'detail' => trim((string) ($inc->notes ?? $inc->note ?? $inc->description ?? '')), 'customer' => 'Ada kendala pada pesanan Anda. Tim sedang menindaklanjuti.', 'min' => self::CUSTOMER, 'badge' => 'KENDALA', 'actor_id' => $inc->reported_by ?? $inc->user_id ?? null, 'meta' => []];
                }
            }
        } catch (\Throwable $e) {}

        try {
            if ($tOvr) {
                $q = DB::table($tOvr);
                $q->where(function ($w) use ($order, $batchIds, $tOvr, $pg) {
                    $any = false;
                    if (self::hasC($tOvr, 'order_id')) { $w->orWhere('order_id', $order->id); $any = true; }
                    if (self::hasC($tOvr, 'entity_id') && self::hasC($tOvr, 'entity_type')) {
                        $w->orWhere(function ($x) use ($order) { $x->where('entity_type', 'like', '%order%')->where('entity_id', $order->id); });
                        if ($batchIds->count()) $w->orWhere(function ($x) use ($batchIds) { $x->where('entity_type', 'like', '%batch%')->whereIn('entity_id', $batchIds); });
                        $any = true;
                    }
                    if (self::hasC($tOvr, 'context_json')) {
                        if ($pg) $w->orWhereRaw('context_json::text like ?', ['%"order_id":' . $order->id . '%']);
                        else $w->orWhere('context_json', 'like', '%"order_id":' . $order->id . '%');
                        $any = true;
                    }
                    if (!$any) $w->whereRaw('1 = 0');
                });
                foreach ($q->orderBy('id')->get() as $ov) {
                    $ev[] = ['t' => (string) $ov->created_at, 'icon' => 'alert', 'tone' => 'warning', 'title' => 'Keputusan khusus · ' . ($ov->warning_code ?? 'override'), 'detail' => trim((string) ($ov->reason ?? $ov->message ?? '')), 'customer' => '', 'min' => self::FULL, 'badge' => 'KEPUTUSAN', 'actor_id' => $ov->actor_id ?? null, 'meta' => []];
                }
            }
        } catch (\Throwable $e) {}

        $delivered = 0.0;
        try {
            if ($tDel) {
                $dCol = self::hasC($tDel, 'production_batch_id') ? 'production_batch_id' : (self::hasC($tDel, 'order_id') ? 'order_id' : null);
                $ids = $dCol === 'production_batch_id' ? $batchIds : collect([$order->id]);
                if ($dCol && $ids->count()) foreach (DB::table($tDel)->whereIn($dCol, $ids)->orderBy('id')->get() as $d) {
                    $qty = (float) $d->delivered_quantity;
                    $delivered += $qty;
                    $ev[] = ['t' => (string) ($d->delivered_at ?? $d->created_at), 'icon' => 'truck', 'tone' => 'success', 'title' => 'Terkirim / diambil', 'detail' => $num($qty) . ' unit · kode ' . ($d->delivery_code ?? '-'), 'customer' => $num($qty) . ' unit pesanan Anda telah dikirim / diambil.', 'min' => self::CUSTOMER, 'badge' => (string) ($d->qc_cycle_tag ?? 'KIRIM'), 'actor_id' => null, 'meta' => ['unit' => $qty]];
                }
            }
        } catch (\Throwable $e) {}

        usort($ev, fn ($a, $b) => strcmp($a['t'], $b['t']));
        $names = [];
        if ($level === self::FULL) {
            $ids = collect($ev)->pluck('actor_id')->filter()->unique()->values();
            if ($ids->count() && self::hasT('users') && self::hasC('users', 'name')) $names = DB::table('users')->whereIn('id', $ids)->pluck('name', 'id')->all();
        }
        $out = [];
        foreach ($ev as $e) {
            if ($e['min'] > $level) continue;
            $e['detail'] = $level === self::CUSTOMER ? ($e['customer'] !== '' ? $e['customer'] : $e['detail']) : $e['detail'];
            $e['actor'] = $level === self::FULL ? ($names[$e['actor_id']] ?? null) : null;
            unset($e['actor_id'], $e['customer']);
            $out[] = $e;
        }

        $total = (float) $order->items->sum('quantity');
        $passed = (float) $batches->sum('qc_passed_quantity');
        $rework = (float) $batches->sum('qc_defect_pending');
        $pct = $total > 0 ? (int) min(100, round($delivered / $total * 100)) : 0;

        return ['events' => $out, 'total' => $total, 'delivered' => $delivered, 'passed' => $passed, 'rework' => $rework, 'pct' => $pct, 'stage' => self::stageLabel((string) $order->status, $delivered, $total), 'level' => $level, 'viewer' => self::labelFor($level), 'invoice' => (string) $order->invoice_number, 'hist_table' => $tHist];
    }

    public static function stageIndex(string $stage): int
    {
        $s = strtolower($stage);
        if (str_contains($s, 'selesai') || str_contains($s, 'terkirim penuh') || str_contains($s, 'batal')) return 4;
        if (str_contains($s, 'siap')) return 3;
        if (str_contains($s, 'quality') || str_contains($s, 'qc')) return 2;
        if (str_contains($s, 'cetak') || str_contains($s, 'processing')) return 1;
        return 0;
    }
    private static function stageLabel(string $status, float $delivered, float $total): string
    {
        if ($status === 'completed' || ($total > 0 && $delivered >= $total)) return 'Selesai';
        if ($status === 'shipping') return 'Siap kirim';
        if ($status === 'qc') return 'Quality Control';
        if ($status === 'processing') return 'Sedang dicetak';
        if ($status === 'paid') return 'Antre konfirmasi';
        if ($status === 'cancelled') return 'Dibatalkan';
        return ucfirst($status);
    }
    private static function statusIcon(string $s): string
    {
        return match ($s) { 'paid' => 'check', 'processing' => 'printer', 'qc' => 'shield', 'shipping' => 'truck', 'completed' => 'check', 'cancelled' => 'x', default => 'clock' };
    }
    private static function statusTone(string $s): string
    {
        return match ($s) { 'paid' => 'success', 'processing' => 'info', 'qc' => 'info', 'shipping' => 'success', 'completed' => 'success', 'cancelled' => 'danger', default => 'neutral' };
    }
    private static function statusTitle(string $s): string
    {
        return match ($s) { 'paid' => 'Pembayaran diverifikasi', 'processing' => 'Masuk antrian cetak', 'qc' => 'Pemeriksaan kualitas', 'shipping' => 'Siap kirim / diambil', 'completed' => 'Pesanan selesai', 'cancelled' => 'Pesanan dibatalkan', default => 'Status: ' . $s };
    }
    private static function statusCustomer(string $s): string
    {
        return match ($s) { 'paid' => 'Pembayaran Anda telah diverifikasi.', 'processing' => 'Pesanan Anda sedang dicetak.', 'qc' => 'Pesanan Anda sedang diperiksa kualitasnya.', 'shipping' => 'Pesanan Anda siap dikirim / diambil.', 'completed' => 'Pesanan Anda selesai. Terima kasih.', 'cancelled' => 'Pesanan dibatalkan.', default => 'Perkembangan pesanan Anda.' };
    }
}