<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Supplier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProductionBatch;
use App\Models\PurchaseRequest;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Material;
use App\Models\Service;
use App\Models\Size;
use App\Models\ServiceBom;
use App\Models\DecisionOverride;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class BusinessSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Memulai BusinessSeeder...');

        // === 1. STAFF INTERNAL ===
        $staff = [];
        $staff['cs1'] = User::firstOrCreate(
            ['email' => 'cs1@fcmurnijaya.com'],
            ['name' => 'Siti Aminah', 'password' => Hash::make('password'), 'role' => 'cs', 'status' => 'active', 'phone' => '081234567890']
        );
        $staff['cs2'] = User::firstOrCreate(
            ['email' => 'cs2@fcmurnijaya.com'],
            ['name' => 'Budi Santoso', 'password' => Hash::make('password'), 'role' => 'cs', 'status' => 'active', 'phone' => '081234567891']
        );
        $staff['cs3'] = User::firstOrCreate(
            ['email' => 'cs3@fcmurnijaya.com'],
            ['name' => 'Dewi Lestari', 'password' => Hash::make('password'), 'role' => 'cs', 'status' => 'active', 'phone' => '081234567892']
        );
        $staff['prod1'] = User::firstOrCreate(
            ['email' => 'produksi1@fcmurnijaya.com'],
            ['name' => 'Ahmad Rizki', 'password' => Hash::make('password'), 'role' => 'produksi', 'status' => 'active', 'phone' => '081234567893']
        );
        $staff['prod2'] = User::firstOrCreate(
            ['email' => 'produksi2@fcmurnijaya.com'],
            ['name' => 'Joko Widodo', 'password' => Hash::make('password'), 'role' => 'produksi', 'status' => 'active', 'phone' => '081234567894']
        );

        $this->command->info('✓ Staff internal: ' . count($staff));

        // === 2. PELANGGAN ===
        $customers = [];
        $customerData = [
            ['PT Maju Jaya', 'maju@jaya.com', '08111111111', 'Jl. Sudirman No. 10, Jakarta', 'corporate', 'vip'],
            ['CV Berkah Sentosa', 'berkah@sentosa.com', '08122222222', 'Jl. Gatot Subroto No. 5, Bandung', 'corporate', 'regular'],
            ['Toko Kain Indah', 'indah@kain.com', '08133333333', 'Jl. Asia Afrika No. 20, Bandung', 'reseller', 'regular'],
            ['Boutique Sarah', 'sarah@boutique.com', '08144444444', 'Jl. Kemang Raya No. 15, Jakarta', 'reseller', 'vip'],
            ['Konveksi Putra', 'putra@konveksi.com', '08155555555', 'Jl. Cibaduyut No. 8, Bandung', 'reseller', 'regular'],
            ['Fashion House', 'fashion@house.com', '08166666666', 'Jl. Dago No. 25, Bandung', 'reseller', 'regular'],
            ['UD Sejahtera', 'sejahtera@ud.com', '08177777777', 'Jl. Pahlawan No. 12, Surabaya', 'reseller', 'regular'],
            ['PT Garmen Nusantara', 'garmen@nusantara.com', '08188888888', 'Jl. Industri No. 30, Tangerang', 'corporate', 'vip'],
            ['Teksil Mandiri', 'mandiri@teksil.com', '08199999999', 'Jl. Raya Bogor No. 45, Jakarta', 'reseller', 'regular'],
            ['Creative Studio', 'creative@studio.com', '08200000000', 'Jl. Senopati No. 7, Jakarta', 'reseller', 'regular'],
            ['Distro Urban', 'urban@distro.com', '08211111111', 'Jl. Braga No. 18, Bandung', 'reseller', 'regular'],
            ['Home Decor Plus', 'homedecor@plus.com', '08222222222', 'Jl. Pondok Indah No. 22, Jakarta', 'reseller', 'regular'],
        ];

        foreach ($customerData as $i => $data) {
            $customers[] = User::firstOrCreate(
                ['email' => $data[1]],
                [
                    'name' => $data[0],
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'status' => 'active',
                    'phone' => $data[2],
                    'address' => $data[3],
                    'customer_type' => $data[4],
                    'tier' => $data[5],
                    'company_name' => $data[0],
                ]
            );
        }

        $this->command->info('✓ Pelanggan: ' . count($customers));

        // === 3. SUPPLIER ===
        $suppliers = [];
        $supplierData = [
            ['PT Kain Prima', 'Bapak Hendra', '08511111111', 'hendra@kainprima.com', 'Jl. tekstil No. 1, Bandung'],
            ['CV Benang Jaya', 'Ibu Ratna', '08522222222', 'ratna@benangjaya.com', 'Jl. Industri No. 5, Surabaya'],
            ['UD Warna Cerah', 'Bapak Agus', '08533333333', 'agus@warnacerah.com', 'Jl. Kimia No. 10, Jakarta'],
            ['PT Tinta Digital', 'Bapak Rudi', '08544444444', 'rudi@tintadigital.com', 'Jl. Percetakan No. 8, Tangerang'],
            ['CV Bahan Baku', 'Ibu Siti', '08555555555', 'siti@bahanbaku.com', 'Jl. Gudang No. 15, Bekasi'],
        ];

        foreach ($supplierData as $data) {
            $suppliers[] = Supplier::firstOrCreate(
                ['name' => $data[0]],
                [
                    'contact_person' => $data[1],
                    'phone' => $data[2],
                    'email' => $data[3],
                    'address' => $data[4],
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('✓ Supplier: ' . count($suppliers));

        // === 4. PESANAN, INVOICE, PEMBAYARAN, PRODUKSI ===
        $services = Service::where('is_active', true)->get();
        $materials = Material::where('is_active', true)->get();
        $sizes = Size::where('is_active', true)->get();
        $boms = ServiceBom::where('is_active', true)->get();

        // Buat BOM dummy untuk setiap service jika belum ada
        if ($boms->isEmpty()) {
            foreach ($services as $svc) {
                $bom = ServiceBom::create([
                    'service_id' => $svc->id,
                    'code' => 'BOM-' . $svc->slug,
                    'name' => 'BOM ' . $svc->name,
                    'base_unit' => 'm2',
                    'is_active' => true,
                    'version' => 1,
                    'scrap_percentage' => 0,
                    'dimension_required' => false,
                ]);
                $boms->push($bom);
            }
            $this->command->info('✓ BOM dummy dibuat: ' . $services->count());
        }

        if ($services->isEmpty() || $materials->isEmpty() || $sizes->isEmpty()) {
            $this->command->error('Master data (services/materials/sizes) kosong. Jalankan seeder lain dulu.');
            return;
        }

        $orderStatuses = ['unpaid', 'partial', 'paid', 'completed', 'cancelled'];
        $orderStatusWeights = [5, 5, 10, 8, 2]; // bobot
        $statuses = [];
        foreach ($orderStatusWeights as $i => $w) {
            for ($j = 0; $j < $w; $j++) $statuses[] = $orderStatuses[$i];
        }
        shuffle($statuses);

        $ordersCreated = 0;
        $invoicesCreated = 0;
        $paymentsCreated = 0;
        $batchesCreated = 0;

        for ($i = 0; $i < 30; $i++) {
            $customer = $customers[array_rand($customers)];
            $status = $statuses[$i] ?? 'paid';
            $daysAgo = rand(1, 90);
            $orderDate = Carbon::now()->subDays($daysAgo);
            $deadline = $orderDate->copy()->addDays(rand(3, 14));

            $order = Order::create([
                'user_id' => $customer->id,
                'invoice_number' => 'INV-' . $orderDate->format('Ymd') . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'status' => $status,
                'delivery_method' => rand(0, 1) ? 'pickup' : 'delivery',
                'shipping_address' => $customer->address,
                'notes' => 'Pesanan simulasi #' . ($i + 1),
                'priority' => ['normal', 'priority', 'express'][rand(0, 2)],
                'deadline_date' => $deadline->toDateString(),
                'created_at' => $orderDate,
                'updated_at' => $orderDate,
            ]);

            // Order items (1-3 item per order)
            $numItems = rand(1, 3);
            $totalAmount = 0;
            for ($j = 0; $j < $numItems; $j++) {
                $service = $services->random();
                $material = $materials->random();
                $size = $sizes->random();
                $qty = rand(1, 5);
                $area = (float) $size->area_m2 * $qty;
                $unitService = (float) $service->price_per_m2;
                $unitMaterial = (float) $material->price_per_m2;
                $subtotal = round(($unitService + $unitMaterial) * $area, 2);
                $discount = rand(0, 1) ? round($subtotal * 0.1, 2) : 0;
                $finalSubtotal = $subtotal - $discount;
                $totalAmount += $finalSubtotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'material_id' => $material->id,
                    'size_id' => $size->id,
                    'quantity' => $qty,
                    'area_m2' => $area,
                    'unit_price_service' => $unitService,
                    'unit_price_material' => $unitMaterial,
                    'subtotal' => $subtotal,
                    'final_subtotal' => $finalSubtotal,
                    'discount' => $discount,
                    'duration_multiplier' => 1,
                    'duration_fee' => 0,
                    'duration_name' => 'Reguler',
                    'duration_days' => 3,
                    'design_option' => 'none',
                    'design_fee' => 0,
                    'created_at' => $orderDate,
                    'updated_at' => $orderDate,
                ]);
            }

            $ordersCreated++;

            // Invoice (kecuali cancelled)
            if ($status !== 'cancelled') {
                $totalPaid = 0;
                $invoiceStatus = 'unpaid';

                if ($status === 'paid' || $status === 'completed') {
                    $totalPaid = $totalAmount;
                    $invoiceStatus = 'paid';
                } elseif ($status === 'partial') {
                    $totalPaid = round($totalAmount * 0.5, 2);
                    $invoiceStatus = 'partial';
                }

                $invoice = Invoice::create([
                    'order_id' => $order->id,
                    'subtotal' => $totalAmount,
                    'shipping_cost' => 0,
                    'discount' => 0,
                    'total_amount' => $totalAmount,
                    'status' => $invoiceStatus,
                    'due_date' => $deadline->toDateString(),
                    'paid_at' => ($totalPaid == $totalAmount) ? $orderDate->copy()->addDays(rand(1, 5))->toDateTimeString() : null,
                    'total_paid' => $totalPaid,
                    'payment_method' => 'transfer',
                    'created_at' => $orderDate,
                    'updated_at' => $orderDate,
                ]);

                $invoicesCreated++;

                // Payments
                if ($totalPaid > 0) {
                    $numPayments = ($status === 'partial') ? 1 : rand(1, 2);
                    $remaining = $totalPaid;

                    for ($k = 0; $k < $numPayments && $remaining > 0; $k++) {
                        $payAmount = ($k == $numPayments - 1) ? $remaining : round($remaining / ($numPayments - $k), 2);
                        $remaining -= $payAmount;

                        $isVerified = rand(0, 4) > 0; // 80% verified
                        $payDate = $orderDate->copy()->addDays(rand(1, 10));

                        Payment::create([
                            'invoice_id' => $invoice->id,
                            'user_id' => $customer->id,
                            'amount' => $payAmount,
                            'payment_method' => 'transfer',
                            'status' => $isVerified ? 'verified' : 'pending',
                            'verified_at' => $isVerified ? $payDate->toDateTimeString() : null,
                            'created_at' => $payDate,
                            'updated_at' => $payDate,
                        ]);

                        $paymentsCreated++;
                    }
                }

                // Production Batches (1-2 per order item)
                if ($status !== 'unpaid') {
                    $orderItems = $order->items;
                    foreach ($orderItems as $item) {
                        $numBatches = rand(1, 2);
                        for ($b = 0; $b < $numBatches; $b++) {
                            $batchStatus = ['delivered', 'in_progress', 'waiting_material'][rand(0, 2)];
                            $finishedAt = ($batchStatus === 'delivered') ? $deadline->copy()->subDays(rand(0, 3))->toDateTimeString() : null;
                            $neededBy = $deadline->toDateString();

                            ProductionBatch::create([
                                'batch_number' => 'PB-' . $order->invoice_number . '-' . $item->id . '-' . ($b + 1),
                                'order_item_id' => $item->id,
                                'service_bom_id' => $boms->isNotEmpty() ? $boms->random()->id : null,
                                'bom_version' => 1,
                                'quantity' => $item->quantity,
                                'status' => $batchStatus,
                                'readiness_status' => ($batchStatus === 'waiting_material') ? 'menunggu_bahan' : 'siap_produksi',
                                'priority' => $order->priority,
                                'needed_by_date' => $neededBy,
                                'finished_at' => $finishedAt,
                                'actual_material_cost' => ($batchStatus === 'delivered') ? round((float) $item->unit_price_material * $item->area_m2 * 0.8, 2) : 0,
                                'created_at' => $orderDate,
                                'updated_at' => $finishedAt ? Carbon::parse($finishedAt) : $orderDate,
                            ]);

                            $batchesCreated++;
                        }
                    }
                }
            }
        }

        $this->command->info("✓ Pesanan: $ordersCreated");
        $this->command->info("✓ Invoice: $invoicesCreated");
        $this->command->info("✓ Pembayaran: $paymentsCreated");
        $this->command->info("✓ Production Batch: $batchesCreated");

        // === 5. PURCHASE REQUESTS & RECEIPTS ===
        $prCreated = 0;
        $receiptCreated = 0;

        for ($i = 0; $i < 8; $i++) {
            $material = $materials->random();
            $supplier = $suppliers[array_rand($suppliers)];
            $daysAgo = rand(1, 60);
            $prDate = Carbon::now()->subDays($daysAgo);
            $qty = rand(10, 100);
            $unitCost = (float) $material->purchase_price;

            $prStatus = ['pending', 'approved', 'partially_received', 'received'][rand(0, 3)];
            $receivedQty = 0;

            if ($prStatus === 'received') {
                $receivedQty = $qty;
            } elseif ($prStatus === 'partially_received') {
                $receivedQty = round($qty * 0.6, 2);
            }

            $pr = PurchaseRequest::create([
                'pr_number' => 'PR-' . $prDate->format('Ymd') . '-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'material_id' => $material->id,
                'requested_quantity' => $qty,
                'approved_quantity' => ($prStatus !== 'pending') ? $qty : null,
                'received_quantity' => $receivedQty,
                'unit' => $material->unit,
                'estimated_cost' => round($qty * $unitCost, 2),
                'urgency' => ['low', 'normal', 'high'][rand(0, 2)],
                'reason' => 'Stok menipis',
                'status' => $prStatus,
                'requested_by' => $staff['prod1']->id,
                'needed_by_date' => $prDate->copy()->addDays(7)->toDateString(),
                'approved_at' => ($prStatus !== 'pending') ? $prDate->copy()->addDays(1)->toDateTimeString() : null,
                'created_at' => $prDate,
                'updated_at' => $prDate,
            ]);

            $prCreated++;

            // Purchase Receipt (jika ada yang diterima)
            if ($receivedQty > 0 && rand(0, 1)) {
                $receiptDate = $prDate->copy()->addDays(rand(3, 10));

                $receipt = PurchaseReceipt::create([
                    'bpb_number' => 'BPB-' . $receiptDate->format('Ymd') . '-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                    'supplier_id' => $supplier->id,
                    'purchase_request_id' => $pr->id,
                    'receipt_date' => $receiptDate->toDateString(),
                    'total_cost' => round($receivedQty * $unitCost, 2),
                    'status' => 'completed',
                    'received_by' => $staff['prod1']->id,
                    'created_at' => $receiptDate,
                    'updated_at' => $receiptDate,
                ]);

                PurchaseReceiptItem::create([
                    'purchase_receipt_id' => $receipt->id,
                    'material_id' => $material->id,
                    'quantity' => $receivedQty,
                    'unit' => $material->unit,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($receivedQty * $unitCost, 2),
                    'quantity_received' => $receivedQty,
                    'quantity_accepted' => $receivedQty,
                    'quantity_rejected' => 0,
                    'purchase_request_id' => $pr->id,
                    'created_at' => $receiptDate,
                    'updated_at' => $receiptDate,
                ]);

                $receiptCreated++;
            }
        }

        $this->command->info("✓ Purchase Request: $prCreated");
        $this->command->info("✓ Purchase Receipt: $receiptCreated");

        // === 6. DECISION OVERRIDES (Jejak Audit) ===
        $overridesCreated = 0;
        for ($i = 0; $i < 5; $i++) {
            DecisionOverride::create([
                'actor_id' => $staff['cs1']->id,
                'actor_role' => 'cs',
                'module' => ['finance', 'inventory', 'production', 'master', 'user'][rand(0, 4)],
                'entity_type' => 'User',
                'entity_id' => $customers[array_rand($customers)]->id,
                'warning_code' => 'ROLE_CHANGE',
                'message' => 'Upgrade tier pelanggan dari customer ke reseller',
                'reason' => 'Pelanggan aktif 6 bulan',
                'context_json' => json_encode(['old_tier' => 'regular', 'new_tier' => 'vip']),
                'created_at' => Carbon::now()->subDays(rand(1, 30)),
                'updated_at' => Carbon::now()->subDays(rand(1, 30)),
            ]);
            $overridesCreated++;
        }

        $this->command->info("✓ Decision Overrides: $overridesCreated");

        $this->command->info('✅ BusinessSeeder selesai!');
    }
}