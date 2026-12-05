<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\DecisionOverride;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

#[Layout('components.layouts.admin')]
#[Title('Kanal Pembayaran')]
class PaymentChannels extends Component
{
    use WithFileUploads;

    public string $qris_merchant = '';
    public string $ewallet_provider = '';
    public string $ewallet_number = '';
    public string $ewallet_holder = '';
    public string $changeReason = '';
    public $qris = null;

    public ?string $qrisPath = null;

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin'], true)) {
            abort(403, 'Kanal pembayaran hanya dapat diatur owner.');
        }

        $v = $this->readAll();
        $this->qris_merchant = (string) ($v['qris_merchant'] ?? '');
        $this->ewallet_provider = (string) ($v['ewallet_provider'] ?? '');
        $this->ewallet_number = (string) ($v['ewallet_number'] ?? '');
        $this->ewallet_holder = (string) ($v['ewallet_holder'] ?? '');
        $this->qrisPath = (string) ($v['qris_image'] ?? '') ?: null;
    }

    /** Dihitung setiap permintaan — bukan disimpan di properti private. */
    private function cols(): array
    {
        return Schema::hasTable('shop_settings') ? Schema::getColumnListing('shop_settings') : [];
    }

    private function isKv(): bool
    {
        $c = $this->cols();
        return in_array('key', $c, true) && in_array('value', $c, true);
    }

    private function readAll(): array
    {
        $cols = $this->cols();
        if (empty($cols)) return [];

        try {
            if ($this->isKv()) return DB::table('shop_settings')->pluck('value', 'key')->all();
            $row = DB::table('shop_settings')->orderBy('id')->first();
            return $row ? (array) $row : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function write(array $data): void
    {
        $cols = $this->cols();
        if (empty($cols)) {
            throw new \RuntimeException('Tabel shop_settings belum siap. Jalankan php artisan migrate.');
        }

        $hasUpd = in_array('updated_at', $cols, true);
        $hasCre = in_array('created_at', $cols, true);
        $kv = $this->isKv();

        DB::transaction(function () use ($data, $cols, $hasUpd, $hasCre, $kv) {
            if ($kv) {
                foreach ($data as $k => $v) {
                    $payload = ['value' => (string) $v];
                    if ($hasUpd) $payload['updated_at'] = now();

                    if (DB::table('shop_settings')->where('key', $k)->exists()) {
                        DB::table('shop_settings')->where('key', $k)->update($payload);
                    } else {
                        $payload['key'] = $k;
                        if ($hasCre) $payload['created_at'] = now();
                        DB::table('shop_settings')->insert($payload);
                    }
                }
                return;
            }

            $payload = [];
            foreach ($data as $k => $v) {
                if (in_array($k, $cols, true)) $payload[$k] = (string) $v;
            }
            if (empty($payload)) return;
            if ($hasUpd) $payload['updated_at'] = now();

            $row = DB::table('shop_settings')->orderBy('id')->first();
            if ($row) {
                DB::table('shop_settings')->where('id', $row->id)->update($payload);
            } else {
                if ($hasCre) $payload['created_at'] = now();
                DB::table('shop_settings')->insert($payload);
            }
        });

        if (class_exists(\App\Support\ShopSettings::class)) {
            try { \App\Support\ShopSettings::flush(); } catch (\Throwable $e) {}
        }
    }

    public function save(): void
    {
        $this->validate([
            'qris_merchant' => 'nullable|string|max:120',
            'ewallet_provider' => 'nullable|string|max:80',
            'ewallet_number' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s().]*$/'],
            'ewallet_holder' => 'nullable|string|max:120',
        ], [
            'ewallet_number.regex' => 'Nomor hanya boleh angka, spasi, +, -, dan tanda kurung.',
        ]);

        $stored = $this->readAll();
        $oldNumber = trim((string) ($stored['ewallet_number'] ?? ''));
        $newNumber = trim($this->ewallet_number);
        $numberChanged = $newNumber !== $oldNumber;
        $reason = trim($this->changeReason);

        if ($numberChanged && $reason === '') {
            $this->addError('changeReason', 'Nomor tujuan pembayaran berubah. Isi alasan agar tercatat.');
            return;
        }

        try {
            $this->write([
                'qris_merchant' => trim($this->qris_merchant),
                'ewallet_provider' => trim($this->ewallet_provider),
                'ewallet_number' => $newNumber,
                'ewallet_holder' => trim($this->ewallet_holder),
            ]);

            if ($numberChanged) {
                DecisionOverride::record('settings', 'ShopSetting', 0, 'PAYMENT_DESTINATION_CHANGED',
                    'Nomor e-wallet tujuan pembayaran diubah.', $reason,
                    ['channel' => 'ewallet', 'old' => $oldNumber, 'new' => $newNumber]);
            }
        } catch (\Throwable $e) {
            session()->flash('pc_error', 'Gagal menyimpan: ' . $e->getMessage());
            return;
        }

        $this->changeReason = '';
        $this->resetErrorBag('changeReason');
        session()->flash('pc_success', 'Kanal pembayaran disimpan. Halaman bayar pelanggan langsung memakai data terbaru.');
    }

    public function saveQris(): void
    {
        $this->validate([
            'qris' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'qris.required' => 'Pilih gambar QRIS terlebih dahulu.',
            'qris.image' => 'File harus berupa gambar.',
            'qris.mimes' => 'Format: JPG, PNG, atau WEBP.',
            'qris.max' => 'Ukuran maksimal 2MB.',
        ]);

        $old = (string) ($this->qrisPath ?? '');

        // Simpan BARU dulu
        $path = $this->qris->store('payment-channels', 'public');
        if (!$path) {
            $this->addError('qris', 'Gagal menyimpan gambar. Coba lagi.');
            return;
        }

        try {
            $this->write(['qris_image' => $path]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            session()->flash('pc_error', 'Gagal menyimpan: ' . $e->getMessage());
            return;
        }

        if ($old !== '' && $old !== $path && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        DecisionOverride::record('settings', 'ShopSetting', 0, 'PAYMENT_QRIS_CHANGED',
            'Gambar QRIS diperbarui.', 'Pembaruan oleh owner.', ['old' => $old, 'new' => $path]);

        $this->qris = null;
        $this->qrisPath = $path;

        session()->flash('pc_success', 'Gambar QRIS diperbarui.');
    }

    public function removeQris(): void
    {
        $old = (string) ($this->qrisPath ?? '');

        try {
            $this->write(['qris_image' => '']);
        } catch (\Throwable $e) {
            session()->flash('pc_error', 'Gagal menyimpan: ' . $e->getMessage());
            return;
        }

        if ($old !== '' && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        DecisionOverride::record('settings', 'ShopSetting', 0, 'PAYMENT_QRIS_CHANGED',
            'Gambar QRIS dihapus.', 'Dihapus oleh owner.', ['old' => $old, 'new' => null]);

        $this->qrisPath = null;
        session()->flash('pc_success', 'Gambar QRIS dihapus. Invoice berkanal QRIS akan diarahkan ke transfer bank.');
    }

    public function render()
    {
        $url = null;
        if ($this->qrisPath) {
            try {
                if (Storage::disk('public')->exists($this->qrisPath)) {
                    $url = Storage::disk('public')->url($this->qrisPath);
                }
            } catch (\Throwable $e) {}
        }

        $bank = $this->readAll();

        return view('livewire.admin.payment-channels', [
            'qrisUrl' => $url,
            'ready' => !empty($this->cols()),
            'bankReady' => trim((string) ($bank['bank_account'] ?? '')) !== '',
            'qrisReady' => $url !== null,
            'walletReady' => trim($this->ewallet_number) !== '',
        ]);
    }
}