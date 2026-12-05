<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function setType(string $table, string $column, string $type): void
    {
        if (Schema::hasColumn($table, $column)) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE {$type} USING {$column}::numeric");
        }
    }

    public function up(): void
    {
        // Semua kuantitas wajib numeric(15,4) — Bagian 2 aturan 1
        $this->setType('materials', 'stock',          'NUMERIC(15,4)');
        $this->setType('materials', 'stock_reserved', 'NUMERIC(15,4)');
        $this->setType('materials', 'minimum_stock',  'NUMERIC(15,4)');
        $this->setType('materials', 'maximum_stock',  'NUMERIC(15,4)');

        // Cuplikan luas pesanan tidak boleh lebih kasar dari master ukuran
        $this->setType('order_items', 'area_m2', 'NUMERIC(15,4)');
        $this->setType('sizes', 'area_m2',   'NUMERIC(15,4)');
        $this->setType('sizes', 'width_cm',  'NUMERIC(15,4)');
        $this->setType('sizes', 'height_cm', 'NUMERIC(15,4)');
    }

    public function down(): void
    {
        // PERINGATAN: rollback membuang desimal ke-3 dan ke-4.
        $this->setType('sizes', 'height_cm', 'NUMERIC(8,2)');
        $this->setType('sizes', 'width_cm',  'NUMERIC(8,2)');
        $this->setType('sizes', 'area_m2',   'NUMERIC(8,4)');
        $this->setType('order_items', 'area_m2', 'NUMERIC(8,2)');
        $this->setType('materials', 'maximum_stock',  'NUMERIC(15,2)');
        $this->setType('materials', 'minimum_stock',  'NUMERIC(15,2)');
        $this->setType('materials', 'stock_reserved', 'NUMERIC(15,2)');
        $this->setType('materials', 'stock',          'NUMERIC(15,2)');
    }
};