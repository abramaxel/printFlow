<?php
namespace App\Http\Controllers;

use App\Models\{Order, SpkScan};

class SpkScanController extends Controller
{
    public const ROLES = ['owner','super_admin','produksi','production'];

    public static function allows(string $role): bool { return in_array($role, self::ROLES, true); }

    public function show(string $key)
    {
        $order = Order::where('spk_key', $key)->firstOrFail();
        $role  = (string) (auth()->user()->role ?? '');
        abort_unless(in_array($role, self::ROLES, true), 403, 'Kartu kerja hanya untuk staf internal.');

        $ua = (string) request()->userAgent();
        SpkScan::create([
            'order_id'   => $order->id,
            'user_id'    => auth()->id(),
            'spk_number' => $order->spk_number,
            'action'     => 'view',
            'ip'         => request()->ip(),
            'device'     => preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? 'mobile' : 'desktop',
            'user_agent' => mb_substr($ua, 0, 255),
        ]);

        return view('spk.scan', ['order' => $order]);
    }
}
