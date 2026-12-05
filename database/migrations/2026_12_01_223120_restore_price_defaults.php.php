<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kolom yang semula ber-default 0, hilang akibat ->change() pada migration presisi mata uang. */
    private array $targets = [
        'materials'   => ['price_per_m2'],
        'services'    => ['price_per_m2'],
        'invoices'    => ['subtotal', 'shipping_cost', 'discount', 'total_paid'],
        'order_items' => ['final_subtotal', 'discount'],
    ];

    public function up(): void
    {
        foreach ($this->targets as $table => $columns) {
            if (!Schema::hasTable($table)) continue;
            foreach ($columns as $col) {
                if (Schema::hasColumn($table, $col)) {
                    DB::statement("ALTER TABLE {$table} ALTER COLUMN {$col} SET DEFAULT 0");
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->targets as $table => $columns) {
            if (!Schema::hasTable($table)) continue;
            foreach ($columns as $col) {
                if (Schema::hasColumn($table, $col)) {
                    DB::statement("ALTER TABLE {$table} ALTER COLUMN {$col} DROP DEFAULT");
                }
            }
        }
    }
};