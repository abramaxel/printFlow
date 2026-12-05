<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Peristiwa sistem (Scheduler/CLI) tidak punya sesi; pelaku dicatat via actor_role.
        DB::statement('ALTER TABLE order_histories ALTER COLUMN user_id DROP NOT NULL');
    }

    public function down(): void
    {
        $ownerId = DB::table('users')->whereIn('role', ['owner', 'super_admin'])->orderBy('id')->value('id');
        if ($ownerId !== null) {
            DB::statement("UPDATE order_histories SET user_id = {$ownerId} WHERE user_id IS NULL");
            DB::statement('ALTER TABLE order_histories ALTER COLUMN user_id SET NOT NULL');
        }
    }
};