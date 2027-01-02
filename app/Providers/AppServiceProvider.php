<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // P0 sistemik: registrasi hook SEBELUM Livewire boot,
        // supaya hydrate/call/render semua ke-attach.
        app('livewire')->componentHook(\App\Support\ComponentRoleGuard::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\Order::observe(\App\Observers\OrderObserver::class);
        \App\Models\Invoice::observe(\App\Observers\InvoiceObserver::class);

        // View Composer untuk badge notifikasi delay (khusus Super Admin)
        View::composer('components.layouts.admin', function ($view) {
            $count = 0;
            try {
                if (auth()->check() && method_exists(auth()->user(), 'isSuperAdmin') && auth()->user()->isSuperAdmin()) {
                    $orders = \App\Models\Order::whereNotIn('status', ['completed', 'cancelled', 'rejected'])
                        ->whereNotNull('deadline_date')
                        ->get();

                    $count = $orders->filter(function ($o) {
                        if (!method_exists($o, 'productionTrace')) return false;
                        $trace = $o->productionTrace();
                        return in_array($trace['state'] ?? '', ['delayed', 'at_risk'], true);
                    })->count();
                }
            } catch (\Throwable $e) {
                // Gagal hitung? Biarkan 0, jangan crash aplikasi
                \Log::warning('delayAlertCount Composer failed: ' . $e->getMessage());
                $count = 0;
            }

            $view->with('delayAlertCount', $count);
        });
    }
}