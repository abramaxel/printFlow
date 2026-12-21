<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('qc_inspections')) return;

        Schema::create('qc_inspections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_item_id')->nullable()->constrained('order_items')->cascadeOnDelete();
            $t->unsignedBigInteger('production_batch_id')->nullable(); // siap untuk UC-22
            $t->unsignedInteger('cycle_number')->default(1);
            $t->unsignedInteger('inspected_quantity');
            $t->unsignedInteger('passed_quantity');
            $t->unsignedInteger('defect_quantity');
            $t->string('evidence_file')->nullable();
            $t->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('is_correction')->default(false);
            $t->unsignedBigInteger('corrects_id')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();

            $t->index(['order_id', 'cycle_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_inspections');
    }
};