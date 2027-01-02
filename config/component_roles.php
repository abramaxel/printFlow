<?php
// P0 sistemik: otorisasi per komponen Livewire = IRISAN middleware rute ∩ guard mount().
// Ditegakkan oleh App\Support\ComponentRoleGuard pada hydrate/call/render.
$owner     = ['owner', 'super_admin'];
$warehouse = ['owner', 'super_admin', 'produksi', 'production'];
$internal  = ['owner', 'super_admin', 'admin', 'cs', 'produksi', 'production'];
$finance   = ['owner', 'super_admin', 'admin', 'cs'];

return [
    \App\Livewire\Admin\ActiveOrders::class        => $internal,
    \App\Livewire\Admin\Dashboard::class           => $internal,
    \App\Livewire\Admin\GlobalSearch::class        => $internal,
    \App\Livewire\Admin\NotificationBell::class    => $internal,
    \App\Livewire\Admin\Orders::class              => $internal,
    \App\Livewire\Admin\OrderShow::class           => $internal,
    \App\Livewire\Admin\ProductionEta::class       => $internal,
    \App\Livewire\Admin\StaffSettings::class       => $internal,
    \App\Livewire\Admin\Categories::class          => $owner,
    \App\Livewire\Admin\Customers::class           => $owner,
    \App\Livewire\Admin\FinanceReport::class       => $owner,
    \App\Livewire\Admin\MrpReport::class           => $owner,
    \App\Livewire\Admin\OwnerCommandCenter::class  => $owner,
    \App\Livewire\Admin\OwnerOpsPanel::class       => $owner,
    \App\Livewire\Admin\PaymentChannels::class     => $owner,
    \App\Livewire\Admin\ProductionMonitor::class   => $owner,
    \App\Livewire\Admin\ProductionReport::class    => $owner,
    \App\Livewire\Admin\ProfitReport::class        => $owner,
    \App\Livewire\Admin\Services::class            => $owner,
    \App\Livewire\Admin\ShopSettings::class        => $owner,
    \App\Livewire\Admin\Sizes::class               => $owner,
    \App\Livewire\Admin\StockValueReport::class    => $owner,
    \App\Livewire\Admin\Materials::class           => $owner,
    \App\Livewire\Admin\GoodsReceipt::class        => $warehouse,
    \App\Livewire\Admin\InventoryDashboard::class  => $warehouse,
    \App\Livewire\Admin\MaterialAuditTrail::class  => $warehouse,
    \App\Livewire\Admin\ProductionRequests::class  => $warehouse,
    \App\Livewire\Admin\PurchaseRequests::class    => $warehouse,
    \App\Livewire\Admin\ServiceBoms::class         => $warehouse,
    \App\Livewire\Admin\StockOpname::class         => $warehouse,
    \App\Livewire\Admin\Suppliers::class           => $warehouse,
    \App\Livewire\Admin\ProductionDashboard::class => $warehouse,
    \App\Livewire\Admin\ProductionQueue::class     => $warehouse,
    \App\Livewire\Admin\OrderCreate::class         => $finance,
    \App\Livewire\Admin\OrderFinance::class        => $finance,
];
