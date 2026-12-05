<?php

namespace App\Services;

use Illuminate\Support\Collection;

class MrpReportService
{
    public function __construct(private \App\Services\MrpEngine $engine) {}

    /** Proyeksi MRP baca-saja. Tidak membuat PR / mengubah batch. */
    public function build(): array
    {
        $rows = $this->engine->runFullMrp(false);
        $f = fn($r, $k) => (float) ($r[$k] ?? 0);

        $kebutuhan = $rows->filter(fn($r) => $f($r, 'aggregate_shortage') > 0 || $f($r, 'net_shortage') > 0)->values();
        $saran     = $rows->filter(fn($r) => !empty($r['needs_pr']))->values();
        $tindakan  = $rows->filter(fn($r) => !empty($r['action_message']) || !empty($r['warnings']))->values();

        return [
            'generated_at' => now(),
            'summary' => [
                'total_bahan' => $rows->count(),
                'kekurangan'  => $kebutuhan->count(),
                'perlu_pr'    => $saran->count(),
                'est_biaya'   => (float) $saran->sum('estimated_cost'),
                'ada_pesan'   => $tindakan->count(),
            ],
            'posisi'    => $rows->values(),
            'kebutuhan' => $kebutuhan,
            'saran'     => $saran,
            'tindakan'  => $tindakan,
        ];
    }
}