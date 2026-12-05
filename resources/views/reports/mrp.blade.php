<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #10201a; }
  h1 { font-size: 16px; margin: 0 0 2px; }
  h2 { font-size: 12px; margin: 14px 0 4px; border-bottom: 2px solid #0a3f33; padding-bottom: 2px; }
  .meta { color: #567; font-size: 9px; margin-bottom: 8px; }
  .cards { width: 100%; margin-bottom: 6px; }
  .cards td { border: 1px solid #cde; padding: 5px 7px; }
  .cards b { font-size: 13px; display: block; }
  table.data { width: 100%; border-collapse: collapse; margin-top: 3px; }
  table.data th { background: #0a3f33; color: #fff; padding: 4px 5px; text-align: left; font-size: 9px; }
  table.data td { border-bottom: 1px solid #dde8e4; padding: 3px 5px; }
  .num { text-align: right; }
  .warn { color: #b45309; font-weight: bold; }
  .bad { color: #b91c1c; font-weight: bold; }
  .muted { color: #89a; }
</style></head>
<body>
  <h1>Laporan MRP — Kebutuhan & Rencana Pembelian Bahan</h1>
  <div class="meta">Dicetak {{ $generated_at->format('d M Y H:i') }} · proyeksi per hari ini · baca-saja</div>

  <table class="cards"><tr>
    <td>Total bahan <b>{{ $summary['total_bahan'] }}</b></td>
    <td>Kekurangan <b>{{ $summary['kekurangan'] }}</b></td>
    <td>Perlu PR <b>{{ $summary['perlu_pr'] }}</b></td>
    <td>Est. biaya <b>Rp {{ number_format($summary['est_biaya'], 0, ',', '.') }}</b></td>
    <td>Pesan tindakan <b>{{ $summary['ada_pesan'] }}</b></td>
  </tr></table>

  <h2>1 · Posisi Stok & ROP*</h2>
  <table class="data">
    <tr><th>Bahan</th><th>Unit</th><th class="num">S</th><th class="num">B</th><th class="num">U</th><th class="num">R</th><th class="num">N</th><th class="num">ROP*</th><th>Status</th><th>Urgensi</th></tr>
    @forelse($posisi as $r)
      <tr>
        <td>{{ $r['material_name'] }}</td><td>{{ $r['unit'] }}</td>
        <td class="num">{{ $r['s'] }}</td><td class="num">{{ $r['b'] }}</td><td class="num">{{ $r['u'] }}</td>
        <td class="num">{{ $r['r'] }}</td><td class="num {{ (float)$r['n'] < 0 ? 'bad' : '' }}">{{ $r['n'] }}</td>
        <td class="num">{{ $r['rop_star'] }}</td><td>{{ $r['status'] }}</td><td>{{ $r['urgency'] }}</td>
      </tr>
    @empty <tr><td colspan="10" class="muted">Tidak ada bahan aktif.</td></tr> @endforelse
  </table>

  <h2>2 · Kebutuhan Bersih</h2>
  <table class="data">
    <tr><th>Bahan</th><th class="num">Kekurangan agregat</th><th class="num">Terjadwal datang</th><th class="num">Kekurangan bersih</th><th>Penyebab</th></tr>
    @forelse($kebutuhan as $r)
      <tr><td>{{ $r['material_name'] }}</td><td class="num">{{ $r['aggregate_shortage'] }}</td><td class="num">{{ $r['scheduled_arrival'] }}</td><td class="num bad">{{ $r['net_shortage'] }}</td><td>{{ $r['shortage_cause'] ?? '-' }}</td></tr>
    @empty <tr><td colspan="5" class="muted">Tidak ada kekurangan.</td></tr> @endforelse
  </table>

  <h2>3 · Saran Pembelian</h2>
  <table class="data">
    <tr><th>Bahan</th><th class="num">Saran qty</th><th>Basis</th><th class="num">Est. biaya</th><th>Butuh tgl</th><th>Pesan sebelum</th><th>PR</th></tr>
    @forelse($saran as $r)
      <tr>
        <td>{{ $r['material_name'] }}</td><td class="num">{{ $r['suggested_order_qty'] }}</td><td>{{ $r['basis'] }}</td>
        <td class="num">Rp {{ number_format((float)$r['estimated_cost'], 0, ',', '.') }}</td>
        <td>{{ $r['needed_by_date'] }}</td><td>{{ $r['release_by_date'] }}</td>
        <td>{{ $r['pr_existing'] ?? $r['pr_created'] ?? 'baru' }}</td>
      </tr>
    @empty <tr><td colspan="7" class="muted">Tidak ada saran pembelian.</td></tr> @endforelse
  </table>

  <h2>4 · Pesan Tindakan & Peringatan</h2>
  <table class="data">
    <tr><th>Bahan</th><th>Pesan</th><th>Peringatan</th></tr>
    @forelse($tindakan as $r)
      <tr><td>{{ $r['material_name'] }}</td><td class="warn">{{ $r['action_message'] ?? '-' }}</td><td>{{ implode(', ', $r['warnings'] ?? []) ?: '-' }}</td></tr>
    @empty <tr><td colspan="3" class="muted">Tidak ada pesan.</td></tr> @endforelse
  </table>
</body></html>