<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Bahan tidak dilacak batch tidak punya batch asal; FK tetap menjaga bila diisi.
        DB::statement('ALTER TABLE batch_material_issues ALTER COLUMN material_batch_id DROP NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DELETE FROM batch_material_issues WHERE material_batch_id IS NULL');
        DB::statement('ALTER TABLE batch_material_issues ALTER COLUMN material_batch_id SET NOT NULL');
    }
};