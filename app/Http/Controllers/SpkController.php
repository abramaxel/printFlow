<?php
namespace App\Http\Controllers;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Picqer\Barcode\BarcodeGeneratorPNG;
class SpkController extends Controller {
    public function show(Order $order) {
        $role = auth()->user()->role ?? '';
        abort_unless(in_array($role,['admin','super_admin','owner','produksi','production']),403);
        abort_unless($order->spk_number,404,'SPK belum terbit — konfirmasi ambil bahan dulu.');
        $order->load(['items.service','user','assignedTo']);
        $png = (new BarcodeGeneratorPNG())->getBarcode($order->spk_number, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 70);
        $order->forceFill(['spk_printed_at'=>now()])->save();
        return Pdf::loadView('pdf.spk',['order'=>$order,'barcode'=>base64_encode($png)])
            ->setPaper('a5','portrait')->stream('SPK-'.$order->spk_number.'.pdf');
    }
}
