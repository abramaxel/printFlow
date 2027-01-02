<?php

/* Penyaji file public disk tanpa symlink (volume non-NTFS); daftar paling awal */
Route::get('/storage/{path}', function (string $path) {
    // Berkas sementara Livewire tidak boleh disajikan lewat rute ini.
    abort_if(str_starts_with($path, 'livewire-tmp/'), 403);

    $base = realpath(storage_path('app/public'));
    $full = realpath($base . '/' . $path);
    abort_unless($full && str_starts_with($full, $base.'/') && is_file($full), 404);

    $u = auth()->user();
    abort_unless($u, 403);
    $role = (string) ($u->role ?? '');
    $ok = in_array($role, ['owner','super_admin','admin','cs','produksi','production','gudang'], true);

    // Avatar sendiri.
    if (!$ok && str_starts_with($path, 'avatars/')) {
        $ok = ((string) $u->getRawOriginal('avatar') === $path);
    }
    // Bukti bayar milik pesanan sendiri.
    if (!$ok) {
        try {
            $ok = \Illuminate\Support\Facades\DB::table('payments')
                ->join('invoices','invoices.id','=','payments.invoice_id')
                ->join('orders','orders.id','=','invoices.order_id')
                ->where('payments.proof_file', $path)
                ->where('orders.user_id', $u->id)
                ->exists();
        } catch (\Throwable $e) { $ok = false; }
    }
    abort_unless($ok, 403, 'Berkas ini bukan milik Anda.');

    return response()->file($full);
})->middleware(['auth'])->where('path', '.*')->name('storage.serve');
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\Login;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Services;
use App\Livewire\Admin\Materials;
use App\Livewire\Admin\Sizes;
use App\Livewire\Admin\OrderCreate;
use App\Livewire\Admin\Orders;
use App\Livewire\Admin\ProductionQueue;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\ProductionMonitor;
use App\Livewire\Customer\CustomerDashboard;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\InvoiceController;

// ==========================================
// HALAMAN UTAMA (Root /)
// ==========================================
Route::get('/', function () {
    if (auth()->check()) {
        $userRole = auth()->user()->role;
        $adminRoles = ['owner', 'super_admin', 'admin', 'cs', 'produksi', 'production'];
        
        if (in_array($userRole, $adminRoles)) {
            return redirect()->route('admin.dashboard');
        }
        
        if ($userRole === 'customer') {
            return redirect()->route('customer.dashboard');
        }
        
        // Fallback untuk role yang tidak dikenali
        auth()->logout();
        return redirect()->route('login')
            ->with('error', 'Role user tidak dikenali. Silakan hubungi administrator.');
    }
    return redirect()->route('login');
});
Route::get('/media/avatar/{user}', [\App\Http\Controllers\AvatarController::class, 'show'])
    ->middleware('auth')
    ->name('media.avatar');

// ==========================================
// LOGOUT
// ==========================================
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// ==========================================
// AUTH ROUTES (Guest Only)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', \App\Livewire\Auth\Login::class)->name('login');
    Route::get('/lupa-password', \App\Livewire\Auth\ForgotPassword::class)->name('password.request');
});

// ==========================================
// EMAIL VERIFICATION
// ==========================================
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect('/');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('message', 'Link verifikasi berhasil dikirim ulang!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// ==========================================
// CUSTOMER DASHBOARD (Panggil Livewire Component)
// ==========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', \App\Livewire\Customer\CustomerDashboard::class)
        ->name('customer.dashboard');

    // 🧾 PDF invoice untuk CUSTOMER (pemilik) — preview & unduh, ber-stempel LUNAS bila paid
    Route::get('/invoice/{invoice}/pdf', [InvoiceController::class, 'preview'])
        ->name('customer.invoices.pdf');
    Route::get('/invoice/{invoice}/pdf/download', [InvoiceController::class, 'download'])
        ->name('customer.invoices.download');
    Route::get('/profile', \App\Livewire\Customer\CustomerProfile::class)
        ->name('customer.profile');
    Route::get('/riwayat', \App\Livewire\Customer\CustomerHistory::class)
        ->name('customer.history');
    Route::get('/pengaturan', \App\Livewire\Customer\CustomerSettings::class)
        ->name('customer.settings');    
});

// ==========================================
// ADMIN & INTERNAL ROUTES
// DIJAGA OLEH MIDDLEWARE 'internal' 
// (Mencegah customer akses via URL manual)
// ==========================================
Route::middleware(['auth', 'internal'])->group(function () {
    Route::get('/admin/dashboard', Dashboard::class)->name('admin.dashboard');
    Route::get('/admin/customers', \App\Livewire\Admin\Customers::class)->name('admin.customers');
    Route::get('/admin/account', \App\Livewire\Admin\StaffSettings::class)->name('admin.account');

    // Production
    Route::get('/admin/production', ProductionQueue::class)->name('admin.production');
    Route::get('/admin/production-monitor', ProductionMonitor::class)->name('admin.production-monitor');
    Route::get('/admin/production/eta', \App\Livewire\Admin\ProductionEta::class)->name('admin.production.eta');
    // Order Management
    Route::get('/admin/orders', Orders::class)->name('admin.orders');
    Route::get('/admin/orders/create', OrderCreate::class)->name('admin.orders.create');
    Route::get('/admin/orders/{order}', OrderShow::class)->name('admin.orders.show');
    Route::get('/admin/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('admin.invoices.download');
    Route::get('/admin/payment-channels', \App\Livewire\Admin\PaymentChannels::class)->name('admin.payment-channels');
    });

    // === MODUL GUDANG / PURCHASING (Owner, Super Admin, Produksi) ===
    Route::middleware(['warehouse'])->group(function () {
        Route::get('/admin/inventory', \App\Livewire\Admin\InventoryDashboard::class)->name('admin.inventory');
        Route::get('/admin/stock-opname', \App\Livewire\Admin\StockOpname::class)->name('admin.stock-opname');
        Route::get('/admin/material-audit-trail', \App\Livewire\Admin\MaterialAuditTrail::class)->name('admin.material-audit-trail');
        Route::get('/admin/service-boms', \App\Livewire\Admin\ServiceBoms::class)->name('admin.service-boms');
        Route::get('/admin/production/requests', \App\Livewire\Admin\ProductionRequests::class)->name('admin.production.requests');

        Route::get('/admin/suppliers', \App\Livewire\Admin\Suppliers::class)->name('admin.suppliers');
        Route::get('/admin/purchase-requests', \App\Livewire\Admin\PurchaseRequests::class)->name('admin.purchase-requests');
        Route::get('/admin/goods-receipt', \App\Livewire\Admin\GoodsReceipt::class)->name('admin.goods-receipt');
        Route::get('/admin/purchase-receipts/{receipt}/pdf', function (\App\Models\PurchaseReceipt $receipt) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('purchase-receipts.bpb', ['receipt' => $receipt]);
            return $pdf->stream($receipt->bpb_number . '.pdf');
        })->name('admin.purchase-receipts.pdf');
    });

    // === MASTER DATA & PENGATURAN TOKO (Owner & Super Admin saja) ===
    Route::middleware(['owner'])->group(function () {
        Route::get('/admin/settings', \App\Livewire\Admin\ShopSettings::class)->name('admin.settings');
        Route::get('/admin/categories', \App\Livewire\Admin\Categories::class)->name('admin.categories');
        Route::get('/admin/services', Services::class)->name('admin.services');
        Route::get('/admin/materials', Materials::class)->name('admin.materials');
        Route::get('/admin/sizes', Sizes::class)->name('admin.sizes');

        // Laporan MRP (owner) — layar + PDF
        Route::get('/admin/reports/mrp', \App\Livewire\Admin\MrpReport::class)->name('admin.reports.mrp');
        Route::get('/admin/reports/mrp/pdf', function () {
            $data = app(\App\Services\MrpReportService::class)->build();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.mrp', $data);
            $pdf->setPaper('a4', 'landscape');
            return $pdf->stream('laporan-mrp-' . now()->format('Ymd-His') . '.pdf');
        })->name('admin.reports.mrp.pdf');

        // Laporan Keuangan (owner) — layar + PDF
        Route::get('/admin/reports/finance', \App\Livewire\Admin\FinanceReport::class)->name('admin.reports.finance');
        Route::get('/admin/reports/finance/pdf', function (\Illuminate\Http\Request $request) {
            $data = app(\App\Services\FinanceReportService::class)->build($request->query('from'), $request->query('to'));
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.finance', $data);
            $pdf->setPaper('a4', 'landscape');
            return $pdf->stream('laporan-keuangan-' . now()->format('Ymd-His') . '.pdf');
        })->name('admin.reports.finance.pdf');

        // Laporan Profit (owner) — margin & diskon
        Route::get('/admin/reports/profit', \App\Livewire\Admin\ProfitReport::class)->name('admin.reports.profit');
        Route::get('/admin/reports/profit/pdf', function (\Illuminate\Http\Request $request) {
            $data = app(\App\Services\ProfitReportService::class)->build($request->query('from'), $request->query('to'));
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.profit', $data);
            $pdf->setPaper('a4', 'landscape');
            return $pdf->stream('laporan-profit-' . now()->format('Ymd-His') . '.pdf');
        })->name('admin.reports.profit.pdf');

        // Laporan Valuasi Stok (owner)
        Route::get('/admin/reports/stock-value', \App\Livewire\Admin\StockValueReport::class)->name('admin.reports.stock-value');
        Route::get('/admin/reports/stock-value/pdf', function () {
            $data = app(\App\Services\StockValueReportService::class)->build();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.stock-value', $data);
            $pdf->setPaper('a4', 'landscape');
            return $pdf->stream('laporan-valuasi-stok-' . now()->format('Ymd-His') . '.pdf');
        })->name('admin.reports.stock-value.pdf');

        // Laporan Produksi (owner)
        Route::get('/admin/reports/production', \App\Livewire\Admin\ProductionReport::class)->name('admin.reports.production');
        Route::get('/admin/reports/production/pdf', function (\Illuminate\Http\Request $request) {
            $data = app(\App\Services\ProductionReportService::class)->build($request->query('from'), $request->query('to'));
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.production', $data);
            $pdf->setPaper('a4', 'landscape');
            return $pdf->stream('laporan-produksi-' . now()->format('Ymd-His') . '.pdf');
        })->name('admin.reports.production.pdf');
    });

    

// ==========================================
// MAGIC LINK ROUTES (Public)
// ==========================================
Route::get('/bayar/{token}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/bayar/{token}', [PaymentController::class, 'upload'])->name('payment.upload');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', \App\Livewire\Auth\Register::class)->name('register');
    Route::redirect('/register', '/daftar');
});

Route::get("/production/spk/{order}",[\App\Http\Controllers\SpkController::class,"show"])->middleware(["auth"])->name("admin.spk");


Route::get("/invoices/{invoice}/pdf",[\App\Http\Controllers\OrderInvoiceController::class,"show"])->middleware(["auth"])->name("admin.invoice.pdf");

Route::get("/spk/{key}",[\App\Http\Controllers\SpkScanController::class,"show"])->middleware(["auth"])->name("spk.scan");

Route::get("/rincian/{invoice}",[\App\Http\Controllers\CustomerOrderDetailController::class,"show"])->middleware(["auth"])->name("customer.orders.detail");
