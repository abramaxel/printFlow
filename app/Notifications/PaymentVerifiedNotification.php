<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentVerifiedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $invoiceNumber,
        public string $customerName,
        public float $amount,
        public int $orderId
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title'   => '💰 Pembayaran Diverifikasi',
            'message' => "Pembayaran Rp " . number_format($this->amount, 0, ',', '.')
                . " untuk {$this->invoiceNumber} ({$this->customerName}) telah diverifikasi.",
            'url'     => route('admin.orders'),
            'icon'    => '💰',
            'type'    => 'success',
            'data'    => [
                'invoice_number' => $this->invoiceNumber,
                'customer_name'  => $this->customerName,
                'amount'         => $this->amount,
                'order_id'       => $this->orderId,
            ],
        ];
    }
}
