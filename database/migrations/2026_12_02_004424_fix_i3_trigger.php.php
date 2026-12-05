<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fungsi harus sadar tabel pemicu: materials memakai id, material_batches memakai material_id.
        // Cabang TG_OP mencegah akses NEW pada peristiwa DELETE.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_batch_sum() RETURNS trigger AS $$
            DECLARE
                mid bigint; s numeric; bsum numeric; tracked boolean;
            BEGIN
                IF TG_TABLE_NAME = 'materials' THEN
                    mid := CASE WHEN TG_OP = 'DELETE' THEN OLD.id ELSE NEW.id END;
                ELSE
                    mid := CASE WHEN TG_OP = 'DELETE' THEN OLD.material_id ELSE NEW.material_id END;
                END IF;

                IF mid IS NULL THEN
                    RETURN NULL;
                END IF;

                SELECT stock, is_batch_tracked INTO s, tracked FROM materials WHERE id = mid;

                IF tracked IS TRUE THEN
                    SELECT COALESCE(SUM(remaining_quantity), 0) INTO bsum
                    FROM material_batches WHERE material_id = mid;

                    IF bsum <> s THEN
                        RAISE EXCEPTION 'I3: SUM(remaining_quantity)=% <> stock=% untuk material_id=%', bsum, s, mid;
                    END IF;
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
    }

    public function down(): void
    {
        // Versi lama (cacat) — hanya untuk keperluan rollback.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_batch_sum() RETURNS trigger AS $$
            DECLARE
                mid bigint; s numeric; bsum numeric; tracked boolean;
            BEGIN
                mid := COALESCE(NEW.material_id, OLD.material_id);
                SELECT stock, is_batch_tracked INTO s, tracked FROM materials WHERE id = mid;
                IF tracked IS TRUE THEN
                    SELECT COALESCE(SUM(remaining_quantity), 0) INTO bsum
                    FROM material_batches WHERE material_id = mid;
                    IF bsum <> s THEN
                        RAISE EXCEPTION 'I3: SUM(remaining_quantity)=% <> stock=% untuk material_id=%', bsum, s, mid;
                    END IF;
                END IF;
                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
    }
};