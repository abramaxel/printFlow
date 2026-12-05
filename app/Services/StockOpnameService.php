<?php

namespace App\Services;

use App\Models\{Material, MaterialBatch, MaterialReservation, StockOpname, StockOpnameItem, SystemParameter, ProductionBatch, BatchMaterialRequirement, MrpEngine};
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;

/** UC-17: opname sebagai DELTA, bukan penimpaan absolut. */
class StockOpnameService
{
    /** Buka lembar: cuplikan per bahan, atau per BATCH bila dilacak batch. */
    public function openSession(array $materialIds, string $scope = 'manual', ?string $notes = null, ?int $categoryId = null): StockOpname
    {
        return DB::transaction(function () use ($materialIds, $scope, $notes, $categoryId) {
            $session = StockOpname::create([
                'opname_number' => 'OPN-' . now()->format('YmdHis'),
                'status' => 'draft', 'scope' => $scope, 'notes' => $notes,
                'category_id' => $categoryId,
                'counted_by' => auth()->id(),
            ]);

            $now = now();
            $count = 0;

            foreach (Material::whereIn('id', $materialIds)->orderBy('id')->lockForUpdate()->get() as $m) {
                if ($m->is_batch_tracked) {
                    foreach (MaterialBatch::where('material_id', $m->id)->where('remaining_quantity', '>', 0)->orderBy('id')->get() as $b) {
                        StockOpnameItem::create([
                            'stock_opname_id' => $session->id, 'material_id' => $m->id,
                            'material_batch_id' => $b->id,
                            'system_qty' => $b->remaining_quantity, 'reserved_qty' => $m->stock_reserved,
                            'expected_quantity' => $b->remaining_quantity,
                            'snapshot_at' => $now, 'unit_cost' => $b->unit_cost,
                        ]);
                        $count++;
                    }
                } else {
                    StockOpnameItem::create([
                        'stock_opname_id' => $session->id, 'material_id' => $m->id,
                        'system_qty' => $m->stock, 'reserved_qty' => $m->stock_reserved,
                        'expected_quantity' => $m->stock,
                        'snapshot_at' => $now, 'unit_cost' => $m->purchase_price,
                    ]);
                    $count++;
                }
            }

            $session->update(['items_count' => $count]);
            return $session;
        });
    }
        /** Tambah bahan ke lembar draft; per BATCH bila dilacak batch. Idempoten. */
    public function addItem(int $sessionId, int $materialId): int
    {
        return DB::transaction(function () use ($sessionId, $materialId) {
            $session = StockOpname::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            if ($session->isLocked()) throw new \RuntimeException('Lembar opname sudah terkunci.');

            $m = Material::whereKey($materialId)->lockForUpdate()->firstOrFail();
            $now = now(); $added = 0;

            if ($m->is_batch_tracked) {
                foreach (MaterialBatch::where('material_id', $m->id)->where('remaining_quantity', '>', 0)->orderBy('id')->get() as $b) {
                    $exists = StockOpnameItem::where('stock_opname_id', $session->id)
                        ->where('material_id', $m->id)->where('material_batch_id', $b->id)->exists();
                    if ($exists) continue;

                    StockOpnameItem::create([
                        'stock_opname_id' => $session->id, 'material_id' => $m->id,
                        'material_batch_id' => $b->id,
                        'system_qty' => $b->remaining_quantity, 'reserved_qty' => $m->stock_reserved,
                        'expected_quantity' => $b->remaining_quantity,
                        'snapshot_at' => $now, 'unit_cost' => $b->unit_cost,
                    ]);
                    $added++;
                }
            } else {
                $exists = StockOpnameItem::where('stock_opname_id', $session->id)
                    ->where('material_id', $m->id)->whereNull('material_batch_id')->exists();
                if (!$exists) {
                    StockOpnameItem::create([
                        'stock_opname_id' => $session->id, 'material_id' => $m->id,
                        'system_qty' => $m->stock, 'reserved_qty' => $m->stock_reserved,
                        'expected_quantity' => $m->stock,
                        'snapshot_at' => $now, 'unit_cost' => $m->purchase_price,
                    ]);
                    $added++;
                }
            }

            $session->update(['items_count' => $session->items()->count()]);
            return $added;
        });
    }

    /** Harapan pada waktu hitung = cuplikan + masuk − keluar s.d. counted_at. */
    private function deltaBetween(int $materialId, ?int $batchId, $from, $to): string
    {
        $q = DB::table('material_movements')
            ->where('material_id', $materialId)
            ->where('movement_date', '>', $from)
            ->where('movement_date', '<=', $to);
        if ($batchId !== null) $q->where('material_batch_id', $batchId);

        $sum = D::fmt(0);
        foreach ($q->get(['movement_type', 'sub_type', 'quantity']) as $r) {
            $qty = D::of($r->quantity);
            $sign = match ($r->movement_type) {
                'in'  => 1,
                'out' => -1,
                'adjustment' => in_array($r->sub_type, ['decrease', 'write_off'], true) ? -1 : 1,
                default => 0,   // reserve & release tidak mengubah fisik
            };
            if ($sign === 0) continue;
            $sum = $sign > 0 ? D::add($sum, $qty) : D::sub($sum, $qty);
        }
        return $sum;
    }

    /** Catat hitungan fisik; hitung harapan & selisih. */
    public function count(int $itemId, string|int|float $physical, ?string $reason = null, ?string $notes = null): StockOpnameItem
    {
        return DB::transaction(function () use ($itemId, $physical, $reason, $notes) {
            $item = StockOpnameItem::whereKey($itemId)->lockForUpdate()->firstOrFail();
            if ($item->opname->isLocked()) throw new \RuntimeException('Lembar opname sudah terkunci.');

            $phys = D::of($physical);
            if (D::isNeg($phys)) throw new \InvalidArgumentException('Fisik hitung tidak boleh negatif.');

            $countedAt = now();
            $delta = $this->deltaBetween($item->material_id, $item->material_batch_id, $item->snapshot_at, $countedAt);
            $expected = D::add($item->system_qty, $delta);
            $variance = D::sub($phys, $expected);

            $item->update([
                'physical_qty' => $phys,
                'counted_at' => $countedAt,
                'expected_quantity' => $expected,
                'variance_qty' => $variance,
                'variance_value' => D::mul($variance, $item->unit_cost),
                'reason' => D::isZero($variance) ? null : $reason,
                'notes' => $notes,
            ]);

            return $item;
        });
    }

        /** Sahkan: lepas reservasi ke proyeksi U dulu, baru terapkan SELISIH sebagai DELTA. */
    public function post(int $sessionId): array
    {
        $D = \App\Support\Decimal::class;

        return DB::transaction(function () use ($sessionId, $D) {
            $session = StockOpname::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            if ($session->isLocked()) throw new \RuntimeException('Lembar opname sudah diposting/dibatalkan.');

            $items = $session->items()->orderBy('material_id')->orderBy('id')->get();
            if ($items->isEmpty()) throw new \RuntimeException('Lembar opname kosong.');

            foreach ($items as $it) {
                if ($it->physical_qty === null) throw new \RuntimeException('Masih ada baris belum dihitung.');
                if (!$D::isZero($it->variance_qty) && trim((string) $it->reason) === '') {
                    throw new \RuntimeException('Setiap selisih wajib punya alasan (PR-05).');
                }
                if ($it->reason === 'other' && trim((string) $it->notes) === '') {
                    throw new \RuntimeException('Alasan "other" wajib dijelaskan pada catatan.');
                }
            }

            $materials = Material::whereIn('id', $items->pluck('material_id')->unique()->sort()->values())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            // (A) Proyeksi saldo & U per bahan
            $totals = [];
            foreach ($items as $it) {
                $var = $D::of($it->variance_qty);
                if ($D::isZero($var)) continue;
                $mid = $it->material_id;
                if (!isset($totals[$mid])) $totals[$mid] = ['stock' => $D::fmt(0), 'expired' => $D::fmt(0)];
                $totals[$mid]['stock'] = $D::add($totals[$mid]['stock'], $var);

                if ($it->material_batch_id !== null) {
                    $b = MaterialBatch::whereKey($it->material_batch_id)->first();
                    $isExpired = $b && ($b->status === 'expired'
                        || ($b->expiry_date && $b->expiry_date->toDateString() < now()->toDateString()));
                    if ($isExpired) $totals[$mid]['expired'] = $D::add($totals[$mid]['expired'], $var);
                }
            }

            // (B) Lepas reservasi TERBARU dulu SEBELUM saldo diturunkan
            $released = 0;
            foreach ($totals as $mid => $t) {
                $m = $materials[$mid];
                $projU = $D::sub($D::add($m->stock, $t['stock']), $D::add($m->b, $t['expired']));
                $released += $this->releaseToUsable($m, $projU, 'opnpre:' . $sessionId);
            }

            // (C) Terapkan SELISIH sebagai DELTA
            $surplus = $D::fmt(0); $shrink = $D::fmt(0); $varCount = 0;

            foreach ($items as $it) {
                $var = $D::of($it->variance_qty);
                if ($D::isZero($var)) continue;
                $varCount++;

                $m = $materials[$it->material_id];

                if ($it->material_batch_id !== null) {
                    $b = MaterialBatch::whereKey($it->material_batch_id)->lockForUpdate()->firstOrFail();
                    $newRemaining = $D::add($b->remaining_quantity, $var);
                    if ($D::isNeg($newRemaining)) throw new \RuntimeException('Penyesuaian membuat sisa batch negatif (I2).');
                    $b->forceFill(['remaining_quantity' => $newRemaining])->save();
                }

                $newStock = $D::add($m->stock, $var);
                if ($D::isNeg($newStock)) throw new \RuntimeException('Penyesuaian membuat saldo negatif (I2).');
                $m->forceFill(['stock' => $newStock])->save();

                app(\App\Services\MrpEngine::class)->recordAdjustment($m, $var, $it->unit_cost, [
                    'material_batch_id' => $it->material_batch_id,
                    'reference_type'    => 'StockOpname',
                    'reference_id'      => $session->id,
                    'idempotency_key'   => 'opn:' . $session->id . ':' . $it->id,
                    'notes'             => 'Opname ' . $session->opname_number . ': ' . $it->reason,
                ]);

                $val = $D::mul($var, $it->unit_cost);
                if ($D::isPos($var)) $surplus = $D::add($surplus, $val);
                else                 $shrink  = $D::add($shrink, $D::mul($var, -1));

                $m->refresh();
            }

            // (D) Pengaman akhir: R <= U
            foreach ($materials as $m) {
                $released += $this->releaseToUsable($m, null, 'opnrel');
            }

            $session->update([
                'status' => 'posted', 'posted_by' => auth()->id(), 'posted_at' => now(),
                'variance_count' => $varCount, 'surplus_value' => $surplus, 'shrinkage_value' => $shrink,
            ]);

            return ['variance_count' => $varCount, 'surplus' => $surplus, 'shrinkage' => $shrink, 'released' => $released];
        });
    }

    /** UC-17: lepas reservasi waktu bayar TERBARU dulu sampai R <= target (default U hidup). */
    private function releaseToUsable(Material $m, ?string $targetU = null, string $keyPrefix = 'opnrel'): int
    {
        $D = \App\Support\Decimal::class;

        $m->refresh();
        $target = $targetU ?? $m->u;
        $excess = $D::sub($m->r, $target);
        if (!$D::isPos($excess)) return 0;

        $reservations = MaterialReservation::where('material_id', $m->id)->active()
            ->orderByDesc('reserved_at')->orderByDesc('id')->lockForUpdate()->get();

        $count = 0;
        foreach ($reservations as $res) {
            if (!$D::isPos($excess)) break;
            $take = $D::min($excess, $res->reserved_quantity);

            $m->forceFill(['stock_reserved' => $D::max(0, $D::sub($m->stock_reserved, $take))])->save();

            $left = $D::sub($res->reserved_quantity, $take);
            if ($D::isZero($left)) $res->update(['status' => 'released']);
            else                   $res->update(['reserved_quantity' => $left]);

            $req = BatchMaterialRequirement::where('production_batch_id', $res->production_batch_id)
                ->where('material_id', $m->id)->first();
            if ($req) {
                $newReserved = $D::max(0, $D::sub($req->reserved_quantity, $take));
                $req->update([
                    'reserved_quantity' => $newReserved,
                    'shortage_quantity' => $D::max(0, $D::sub($req->gross_after_rounding, $D::add($req->issued_quantity, $newReserved))),
                ]);
                ProductionBatch::whereKey($res->production_batch_id)
                    ->update(['readiness_status' => ProductionBatch::READINESS_WAITING]);
            }

            app(\App\Services\MrpEngine::class)->recordAdjustment($m, $D::fmt(0), 0, [
                'movement_type'   => 'release',
                'sub_type'        => 'opname_release',
                'quantity'        => $take,
                'reference_type'  => 'StockOpnameRelease',
                'idempotency_key' => $keyPrefix . ':' . $res->id . ':' . $take,
                'notes'           => 'Opname: R > U, reservasi terbaru dilepas',
            ]);

            $excess = $D::sub($excess, $take);
            $count++;
            $m->refresh();
        }

        return $count;
    }

    /** S5: pembekuan OPSIONAL, bawaan NONAKTIF, batas 8 jam. Hanya menahan mutasi fisik. */
    public function freeze(int $materialId): void
    {
        if (!SystemParameter::bool('opname_freeze_default', false)) {
            // tetap boleh diaktifkan manual; parameter hanya mengatur bawaan
        }
        Material::whereKey($materialId)->update(['opname_locked_at' => now()]);
    }

    public function unfreeze(int $materialId): void
    {
        Material::whereKey($materialId)->update(['opname_locked_at' => null]);
    }

    public function freezeExpired(): int
    {
        $hours = SystemParameter::int('opname_freeze_timeout_hours', 8);
        return Material::whereNotNull('opname_locked_at')
            ->where('opname_locked_at', '<', now()->subHours($hours))
            ->update(['opname_locked_at' => null]);
    }

    /** Dipanggil jalur mutasi fisik; UC-10 & UC-11 TIDAK boleh tertahan (S5). */
    public function assertNotFrozen(Material $m): void
    {
        if ($m->opname_locked_at === null) return;
        $hours = SystemParameter::int('opname_freeze_timeout_hours', 8);
        if ($m->opname_locked_at->lt(now()->subHours($hours))) { $this->unfreeze($m->id); return; }
        throw new \RuntimeException('Bahan sedang dibekukan untuk opname; mutasi fisik ditahan sementara.');
    }
}