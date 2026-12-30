<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('spk_verifications')) {
            Schema::create('spk_verifications', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->unsignedBigInteger('order_item_id')->nullable()->index();
                $t->unsignedBigInteger('production_batch_id')->nullable()->index();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('actor_role',32)->nullable();
                $t->string('result',16);            // match | mismatch
                $t->string('note',500)->nullable();
                $t->string('device',16)->nullable();
                $t->timestamps();
                $t->index(['order_id','order_item_id']);
            });
        }
    }
    public function down(): void { Schema::dropIfExists('spk_verifications'); }
};
