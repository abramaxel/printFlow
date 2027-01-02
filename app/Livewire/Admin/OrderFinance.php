<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\OrderHistory;
use App\Models\SystemParameter;
use App\Mail\InvoiceEmail;

/** @deprecated Jalur tunggal UC-10 adalah OrderShow::recalcInvoice(). Komponen ini diselaraskan, bukan dipasang ganda. */
class OrderFinance extends Component
{
    use WithFileUploads;

    public $order;
    public $order_id;

    public $shipping_cost = 0;
    public $payment_method = 'transfer';
    public $payment_scheme = 'full';

    public $cash_amount = 0;
    public $cash_receipt;

    public $dp_percentage = 0;
    public $installment_count = 1;

    public $admin_notes = '';
    public $cancel_reason = '';
    public $reopen_reason = '';

    protected $rules = [
        'shipping_cost'     => 'required|numeric|min:0',
        'payment_method'    => 'required|in:cash,transfer',
        'payment_scheme'    => 'required|in:full,installment',
        'cash_amount'       => 'nullable|numeric|min:0',
        'cash_receipt'      => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        'dp_percentage'     => 'nullable|numeric|min:0|max:100',
        'installment_count' => 'nullable|integer|min:1|max:12',
        'admin_notes'       => 'nullable|string|max:500',
        'cancel_reason'     => 'nullable|string|min:10|max:500',
        'reopen_reason'     => 'nullable|string|min:10|max:500',
    ];

    public function mount($order): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'admin', 'cs'], true)) {
            abort(403, 'Keuangan pesanan hanya untuk owner, admin, dan CS.');
        }

        $this->order = $order;
        $this->order_id = $order->id;

        if ($order->invoice) {
            $this->shipping_cost = (float) $order->invoice->shipping_cost;
            $this->payment_method = $order->invoice->payment_method ?? 'transfer';
            $this->payment_scheme = $order->invoice->payment_scheme ?? 'full';
        }

        if ($this->isPickup()) $this->shipping_cost = 0;
    }

    private function canManage(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), ['owner', 'super_admin', 'admin', 'cs'], true);
    }

    private function isOwner(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), ['owner', 'super_admin'], true);
    }

    /** Produksi sudah berjalan? Status tidak boleh dimundurkan paksa. */
    private function productionStarted($order): bool
    {
        return in_array((string) $order->status, ['processing', 'qc', 'shipping', 'completed'], true);
    }

    private function logHistory($order, string $from, string $to, string $note, string $action = 'status_change'): void
    {
        OrderHistory::create([
            'order_id' => $order->id,
            'user_id' => auth()->id(),
            'actor_role' => auth()->user()?->role ?? 'system',
            'action' => $action,
            'old_status' => $from,
            'new_status' => $to,
            'notes' => $note,
        ]);
    }

    /* ============ HELPERS ============ */

    public function isPickup(): bool
    {
        return ($this->order->shipping_method ?? 'pickup') === 'pickup';
    }

    public function breakdown(): array
    {
        return Invoice::costBreakdown($this->order);
    }

    public function liveShipping(): float
    {
        return $this->isPickup() ? 0.0 : round((float) $this->shipping_cost, 2);
    }

    public function liveGrand(): float
    {
        return round($this->breakdown()['total_final'] + $this->liveShipping(), 2);
    }

    public function isLocked(): bool
    {
        $inv = $this->order->invoice;
        return $inv && ((float) $inv->total_paid > 0 || $inv->status === 'paid');
    }

    public function updatedPaymentScheme(): void
    {
        $this->dp_percentage = 0;
        $this->installment_count = 1;
    }

    public function updatedPaymentMethod(): void
    {
        $this->cash_amount = 0;
        $this->cash_receipt = null;
    }

    /* ============ GENERATE / UPDATE INVOICE ============ */

    public function generateInvoice()
    {
        if (!$this->canManage()) return;

        $this->validate([
            'shipping_cost'  => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,transfer',
            'payment_scheme' => 'required|in:full,installment',
            'cash_receipt'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($this->isLocked()) {
            $this->addError('shipping_cost', 'Invoice terkunci karena sudah ada pembayaran masuk. Tolak pembayaran tersebut terlebih dahulu untuk mengubah skema.');
            return;
        }

        if ($this->order->invoice && $this->order->invoice->payments()->where('status', 'pending')->count() > 0) {
            $this->addError('payment_scheme', 'Terdapat pembayaran berstatus "Pending". Verifikasi atau tolak terlebih dahulu sebelum mengubah skema.');
            return;
        }

        $bd = $this->breakdown();
        $subtotal = round($bd['total_final'], 2);
        $total_amount = round($subtotal + $this->liveShipping(), 2);

        if ($this->payment_method === 'cash') {
            $this->validate(['cash_amount' => 'required|numeric|min:1']);
            if ((float) $this->cash_amount > $total_amount) {
                $this->addError('cash_amount', 'Nominal tunai tidak boleh melebihi total tagihan.');
                return;
            }
        }

        if ($this->payment_scheme === 'installment') {
            $this->validate([
                'dp_percentage'     => 'required|numeric|min:1|max:100',
                'installment_count' => 'required|integer|min:1|max:12',
            ]);
        }

        $receiptPath = null;
        if ($this->payment_method === 'cash' && $this->cash_receipt) {
            $receiptPath = $this->cash_receipt->store('receipts', 'public');
        }

        $paymentSchedule = null;
        $installmentNotes = null;

        if ($this->payment_scheme === 'installment') {
            $dpAmount = round($total_amount * ($this->dp_percentage / 100), 2);
            $remaining = round($total_amount - $dpAmount, 2);
            $perInstallment = round($remaining / $this->installment_count, 2);

            $paymentSchedule = [];
            if ($dpAmount > 0) {
                $paymentSchedule[] = [
                    'type' => 'DP', 'amount' => $dpAmount, 'status' => 'pending',
                    'description' => 'Down Payment (' . rtrim(rtrim(number_format($this->dp_percentage, 1, '.', ''), '0'), '.') . '%)',
                ];
            }
            for ($i = 1; $i <= $this->installment_count; $i++) {
                $paymentSchedule[] = [
                    'type' => 'Cicilan', 'amount' => $perInstallment, 'status' => 'pending',
                    'description' => 'Cicilan ke-' . $i . ' dari ' . $this->installment_count,
                ];
            }
            $installmentNotes = 'DP ' . $this->dp_percentage . '% (Rp ' . number_format($dpAmount, 0, ',', '.') . '), '
                . $this->installment_count . 'x cicilan @ Rp ' . number_format($perInstallment, 0, ',', '.');
        }

        try {
            DB::transaction(function () use ($subtotal, $total_amount, $receiptPath, $paymentSchedule, $installmentNotes) {
                $invoice = $this->order->invoice()->updateOrCreate(
                    ['order_id' => $this->order->id],
                    [
                        'subtotal'          => $subtotal,
                        'shipping_cost'     => $this->liveShipping(),
                        'total_amount'      => $total_amount,
                        'total_paid'        => 0,
                        'discount'          => $this->breakdown()['total_discount'],
                        'status'            => 'unpaid',
                        'due_date'          => now()->addDays(3),
                        'payment_token'     => $this->order->invoice ? $this->order->invoice->payment_token : Str::random(64),
                        'payment_method'    => $this->payment_method,
                        'payment_scheme'    => $this->payment_scheme,
                        'cash_receipt'      => $receiptPath,
                        'installment_notes' => $installmentNotes,
                        'payment_schedule'  => $paymentSchedule,
                    ]
                );

                $from = $this->order->status;

                if ($this->payment_method === 'cash') {
                    Payment::create([
                        'invoice_id'     => $invoice->id,
                        'user_id'        => $this->order->user_id,
                        'amount'         => (float) $this->cash_amount,
                        'payment_method' => 'cash',
                        'proof_file'     => [$receiptPath],
                        'status'         => 'verified',
                        'verified_at'    => now(),
                    ]);

                    $lunas = (float) $this->cash_amount >= $total_amount;
                    $invoice->update([
                        'total_paid' => (float) $this->cash_amount,
                        'status'     => $lunas ? 'paid' : 'partial',
                        'paid_at'    => $lunas ? now() : null,
                    ]);

                    if (!$this->productionStarted($this->order)
                        && in_array((string) $this->order->status, ['waiting_invoice', 'unpaid'], true)) {
                        $this->order->update(['status' => 'paid']);
                    }
                    $this->logHistory($this->order, $from, 'paid', 'Pembayaran tunai tercatat.');

                    // UC-10 -> UC-11. Service menulis mutasi & batch sendiri.
                    app(\App\Services\MrpEngine::class)->reserveOrderStock($this->order);
                } else {
                    $this->order->update(['status' => 'unpaid']);
                    if ($from !== 'unpaid') $this->logHistory($this->order, $from, 'unpaid', 'Skema pembayaran diperbarui; menunggu pembayaran.');
                }
            });
        } catch (\Throwable $e) {
            session()->flash('finance_error', 'Gagal menyimpan skema: ' . $e->getMessage());
            return;
        }

        session()->flash('finance_success', $this->payment_method === 'cash'
            ? 'Skema pembayaran diperbarui & pembayaran tunai tercatat. Reservasi bahan diproses MRP.'
            : 'Skema pembayaran berhasil diperbarui. Silakan kirim tautan baru ke pelanggan.');
    }

    public function sendInvoiceEmail()
    {
        if (!$this->canManage() || !$this->order->invoice) return;
        Mail::to($this->order->user->email)->send(new InvoiceEmail($this->order->invoice));
        session()->flash('finance_success', 'Softcopy invoice berhasil dikirim ke email pelanggan.');
    }

    /* ============ VERIFIKASI PEMBAYARAN ============ */

    public function verifyPayment($paymentId)
    {
        if (!$this->canManage()) return;

        $payment = Payment::findOrFail($paymentId);
        $invoice = $payment->invoice;
        $order = $invoice->order;

        if ((string) $payment->status === 'verified') {
            session()->flash('finance_success', 'Pembayaran ini sudah diverifikasi sebelumnya.');
            return;
        }

        $skipVerify = null;
        try {
            DB::transaction(function () use (&$payment, &$invoice, &$order, &$skipVerify) {
                // K21: kunci berurutan invoice -> payment -> order, lalu re-check di dalam lock.
                // Tanpa ini, dua verifikasi bersamaan menghitung SUM dari snapshot basi (lost update).
                $invoice = \App\Models\Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                $payment = \App\Models\Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $order   = \App\Models\Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ((string) $payment->status === 'verified') { $skipVerify = 'verified'; return; }
                // K21d: invoice/order yang sudah dibatalkan tidak boleh dihidupkan oleh verifikasi.
                if ($invoice->status === 'cancelled' || (string) $order->status === 'cancelled') { $skipVerify = 'cancelled'; return; }
                $priorVerified = $invoice->payments()
                    ->where('status', 'verified')->where('id', '!=', $payment->id)->count();

                $vfill = [
                    'status'      => 'verified',
                    'admin_notes' => $this->admin_notes,
                    'verified_at' => now(),
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('payments','verified_by')) $vfill['verified_by'] = auth()->id();
                $payment->update($vfill);

                $totalPaid = (float) $invoice->payments()->where('status', 'verified')->sum('amount');
                $remaining = (float) $invoice->total_amount - $totalPaid;
                $invoice->update(['total_paid' => $totalPaid]);

                if ($invoice->payment_schedule) {
                    $schedule = $invoice->payment_schedule;
                    $paymentAmount = (float) $payment->amount;

                    foreach ($schedule as $i => $row) {
                        if ($row['status'] !== 'pending') continue;
                        if (abs((float) $row['amount'] - $paymentAmount) < 1) {
                            $schedule[$i]['status'] = 'verified';
                            break;
                        }
                        if ($paymentAmount >= (float) $row['amount'] && $remaining <= 0) {
                            $schedule[$i]['status'] = 'verified';
                            for ($j = $i + 1; $j < count($schedule); $j++) {
                                $schedule[$j]['status'] = 'verified';
                                $schedule[$j]['description'] .= ' (Dilunasi Dipercepat)';
                            }
                            break;
                        }
                    }
                    $invoice->update(['payment_schedule' => $schedule]);
                }

                $from = $order->status;

                // P0-STATUS-GUARD: produksi berjalan tidak boleh dimundurkan ke 'paid'.
                $lunas = $remaining <= 0;
                $invoice->update([
                    'status'  => $lunas ? 'paid' : ($totalPaid > 0 ? 'partial' : 'unpaid'),
                    'paid_at' => $lunas ? now() : null,
                ]);
                if (!$this->productionStarted($order)
                    && in_array((string) $order->status, ['waiting_invoice', 'unpaid'], true)) {
                    $order->update(['status' => 'paid']);
                }

                if ((string) $order->status !== (string) $from) $this->logHistory($order, $from, (string) $order->status, 'Pembayaran diverifikasi.');

                // Reservasi SEKALI di pembayaran terverifikasi pertama; service idempoten.
                if ($priorVerified === 0) {
                    app(\App\Services\MrpEngine::class)->reserveOrderStock($order);
                }
            }, 3);
        } catch (\Throwable $e) {
            session()->flash('finance_error', 'Gagal memverifikasi: ' . $e->getMessage());
            return;
        }

        if ($skipVerify !== null) {
            if ($skipVerify === 'cancelled') {
                session()->flash('finance_error', 'Invoice/pesanan sudah dibatalkan. Buka kembali invoice dulu bila pembayaran tetap diterima.');
            } else {
                session()->flash('finance_success', 'Pembayaran ini sudah diverifikasi sebelumnya.');
            }
            return;
        }

        $invoice->refresh();
        $remaining = (float) $invoice->total_amount - (float) $invoice->total_paid;

        if ($remaining <= 0) {
            $this->maybeUpgradeTier($order);
            session()->flash('finance_success', 'Pembayaran LUNAS diverifikasi. SPK terbit dan bahan direservasi.');
        } else {
            session()->flash('finance_success', 'Cicilan/DP diverifikasi. Sisa tagihan: Rp ' . number_format($remaining, 0, ',', '.'));
        }

        if (function_exists('notify') && class_exists(\App\Notifications\PaymentVerifiedNotification::class)) {
            notify('owners', new \App\Notifications\PaymentVerifiedNotification(
                invoiceNumber: $invoice->invoice_number,
                customerName: $order->user->name ?? 'Customer',
                amount: (float) $payment->amount,
                orderId: $order->id
            ));
        }

        $this->admin_notes = '';
    }

    /** Ambang VIP dari parameter sistem, bukan angka tertanam. */
    private function maybeUpgradeTier($order): void
    {
        $user = $order->user;
        if (!$user) return;

        $threshold = (float) SystemParameter::val('vip_threshold', '5000000');
        if ($threshold <= 0) return;

        $totalSpent = (float) Invoice::whereHas('order', function ($q) use ($user) {
            $q->where('user_id', $user->id)->where('status', 'paid');
        })->sum('total_amount');

        if ($totalSpent >= $threshold && $user->tier !== 'vip') {
            $user->update(['tier' => 'vip']);
        }
    }

    public function rejectPayment($paymentId)
    {
        if (!$this->canManage()) return;

        $this->validate(['admin_notes' => 'required|string|max:500'], [
            'admin_notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $payment = Payment::findOrFail($paymentId);
        $invoice = $payment->invoice;
        $order = $invoice->order;

        if ((string) $payment->status === 'rejected') {
            session()->flash('finance_success', 'Bukti ini sudah ditolak sebelumnya.');
            return;
        }

        $reverted = false;
        $skipReject = null;

        try {
            DB::transaction(function () use (&$payment, &$invoice, &$order, &$reverted, &$skipReject) {
                // K21b: urutan kunci sama dengan verifyPayment (invoice -> payment -> order).
                $invoice = \App\Models\Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                $payment = \App\Models\Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $order   = \App\Models\Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ((string) $payment->status === 'rejected') { $skipReject = 'rejected'; return; }
                // K21e: invoice batal tidak boleh dihidupkan oleh penolakan bukti.
                if ($invoice->status === 'cancelled' || (string) $order->status === 'cancelled') { $skipReject = 'cancelled'; return; }
                $payment->update([
                    'status'      => 'rejected',
                    'admin_notes' => $this->admin_notes,
                ]);

                $totalPaid = (float) $invoice->payments()->where('status', 'verified')->sum('amount');
                $invoice->update([
                    'total_paid' => $totalPaid,
                    'status'     => $totalPaid >= (float) $invoice->total_amount ? 'paid' : ($totalPaid > 0 ? 'partial' : 'unpaid'),
                ]);

                if ($totalPaid <= 0) {
                    app(\App\Services\MrpEngine::class)->releaseOrderStock($order);

                    if (!$this->productionStarted($order)) {
                        $from = $order->status;
                        $order->update(['status' => 'unpaid']);
                        $this->logHistory($order, $from, 'unpaid', 'Semua pembayaran ditolak; reservasi bahan dilepas.');
                        $reverted = true;
                    }
                }
            }, 3);
        } catch (\Throwable $e) {
            session()->flash('finance_error', 'Gagal menolak bukti: ' . $e->getMessage());
            return;
        }

        if ($skipReject !== null) {
            if ($skipReject === 'cancelled') {
                session()->flash('finance_error', 'Invoice/pesanan sudah dibatalkan. Buka kembali invoice dulu bila bukti tetap harus ditolak.');
            } else {
                session()->flash('finance_success', 'Bukti ini sudah ditolak sebelumnya.');
            }
            return;
        }

        session()->flash('finance_success', $reverted
            ? 'Pembayaran ditolak. Reservasi dilepas dan pesanan kembali belum dibayar.'
            : 'Pembayaran ditolak. Produksi sudah berjalan sehingga status pesanan tidak dimundurkan.');

        $this->admin_notes = '';
    }

    /* ============ PEMBATALAN INVOICE ============ */

    public function cancelInvoice()
    {
        if (!$this->canManage()) return;

        $this->validate(['cancel_reason' => 'required|string|min:10|max:500'], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancel_reason.min' => 'Alasan minimal 10 karakter.',
        ]);

        $invoice = $this->order->invoice;
        if (!$invoice) { $this->addError('cancel_reason', 'Invoice belum dibuat.'); return; }

        if ($this->order->status === 'completed') {
            $this->addError('cancel_reason', 'Pesanan sudah selesai dan tidak bisa dibatalkan.');
            return;
        }

        if ($this->productionStarted($this->order)) {
            $this->addError('cancel_reason', 'Produksi sudah berjalan (' . $this->order->status . '). Pembatalan wajib lewat keputusan produksi, bukan pembatalan invoice.');
            return;
        }

        $hasPayment = (float) $invoice->total_paid > 0;
        if ($hasPayment && !$this->isOwner()) {
            $this->addError('cancel_reason', 'Invoice sudah ada pembayaran masuk. Hanya Owner yang dapat membatalkan.');
            return;
        }

        $cancelBlock = null;
        try {
            DB::transaction(function () use (&$invoice, &$cancelBlock) {
                // K21c: kunci invoice -> order (urutan sama dengan verifyPayment), re-check di dalam lock.
                $invoice = \App\Models\Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                \App\Models\Order::whereKey($this->order->id)->lockForUpdate()->firstOrFail();
                $this->order->refresh();
                if ($invoice->status === 'cancelled') { $cancelBlock = 'already'; return; }
                if ($this->order->status === 'completed') { $cancelBlock = 'completed'; return; }
                if ($this->productionStarted($this->order)) { $cancelBlock = 'production'; return; }
                if ((float) $invoice->total_paid > 0 && !$this->isOwner()) { $cancelBlock = 'owner'; return; }
                $from = $this->order->status;   // tangkap SEBELUM berubah

                $invoice->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancelled_by' => auth()->id(),
                    'cancelled_reason' => $this->cancel_reason,
                    'is_locked' => true,
                ]);

                app(\App\Services\MrpEngine::class)->releaseOrderStock($this->order);
                $this->order->update(['status' => 'cancelled']);

                $this->logHistory($this->order, $from, 'cancelled', 'Invoice dibatalkan. Alasan: ' . $this->cancel_reason, 'invoice_cancelled');
            }, 3);

            if ($cancelBlock !== null) {
                $this->addError('cancel_reason', [
                    'already'    => 'Invoice ini sudah dibatalkan sebelumnya.',
                    'completed'  => 'Pesanan sudah selesai dan tidak bisa dibatalkan.',
                    'production' => 'Produksi sudah berjalan. Pembatalan wajib lewat keputusan produksi.',
                    'owner'      => 'Invoice sudah ada pembayaran masuk. Hanya Owner yang dapat membatalkan.',
                ][$cancelBlock]);
                return;
            }
        } catch (\Throwable $e) {
            session()->flash('finance_error', 'Gagal membatalkan invoice: ' . $e->getMessage());
            return;
        }

        $this->cancel_reason = '';
        session()->flash('finance_success', 'Invoice dibatalkan. Reservasi bahan telah dilepas.');
    }

    public function reopenInvoice()
    {
        if (!$this->isOwner()) {
            $this->addError('reopen_reason', 'Hanya Owner yang dapat membuka kembali invoice.');
            return;
        }

        $this->validate(['reopen_reason' => 'required|string|min:10|max:500'], [
            'reopen_reason.required' => 'Alasan pembukaan kembali wajib diisi.',
            'reopen_reason.min' => 'Alasan minimal 10 karakter.',
        ]);

        $invoice = $this->order->invoice;
        if (!$invoice || $invoice->status !== 'cancelled') {
            $this->addError('reopen_reason', 'Invoice tidak dalam status dibatalkan.');
            return;
        }

        $reopenBlock = false;
        try {
            DB::transaction(function () use (&$invoice, &$reopenBlock) {
                // K21c: kunci invoice -> order, re-check status di dalam lock.
                $invoice = \App\Models\Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                \App\Models\Order::whereKey($this->order->id)->lockForUpdate()->firstOrFail();
                $this->order->refresh();
                if ($invoice->status !== 'cancelled') { $reopenBlock = true; return; }
                $from = $this->order->status;

                $invoice->update([
                    'status' => 'unpaid',
                    'cancelled_at' => null,
                    'cancelled_by' => null,
                    'cancelled_reason' => null,
                    'is_locked' => false,
                ]);

                $this->order->update(['status' => 'unpaid']);
                $this->logHistory($this->order, $from, 'unpaid', 'Invoice dibuka kembali oleh Owner. Alasan: ' . $this->reopen_reason, 'invoice_reopened');
            }, 3);

            if ($reopenBlock) {
                $this->addError('reopen_reason', 'Invoice tidak lagi dalam status dibatalkan.');
                return;
            }
        } catch (\Throwable $e) {
            session()->flash('finance_error', 'Gagal membuka kembali: ' . $e->getMessage());
            return;
        }

        $this->reopen_reason = '';
        session()->flash('finance_success', 'Invoice berhasil dibuka kembali.');
    }

    public function render()
    {
        $this->order = $this->order->fresh([
            'items.service', 'items.material', 'items.size', 'invoice.payments', 'user', 'invoice.cancelledBy',
        ]);
        return view('livewire.admin.order-finance');
    }
}