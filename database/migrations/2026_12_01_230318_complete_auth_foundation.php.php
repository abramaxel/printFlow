<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================================
        // 1) RESET SANDI (UC-18) — tabel lama hanya id + timestamps
        // ============================================================
        Schema::table('password_reset_otps', function (Blueprint $t) {
            if (!Schema::hasColumn('password_reset_otps', 'user_id')) {
                $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            }
            if (!Schema::hasColumn('password_reset_otps', 'identifier'))  $t->string('identifier', 190)->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'channel'))     $t->string('channel', 20)->default('email');
            if (!Schema::hasColumn('password_reset_otps', 'destination')) $t->string('destination', 190)->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'otp_hash'))    $t->string('otp_hash')->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'attempts'))    $t->unsignedTinyInteger('attempts')->default(0);
            if (!Schema::hasColumn('password_reset_otps', 'expires_at'))  $t->timestamp('expires_at')->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'verified_at')) $t->timestamp('verified_at')->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'consumed_at')) $t->timestamp('consumed_at')->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'reset_token')) $t->string('reset_token', 64)->nullable();
            if (!Schema::hasColumn('password_reset_otps', 'ip'))          $t->string('ip', 64)->nullable();
        });
        DB::statement('CREATE INDEX IF NOT EXISTS pro_identifier_idx ON password_reset_otps (identifier, created_at)');
        // Token reset sekali pakai: unik bila sudah diterbitkan
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS pro_reset_token_unique ON password_reset_otps (reset_token) WHERE reset_token IS NOT NULL');

        // ============================================================
        // 2) UBAH EMAIL VERIFIKASI GANDA (UC-20)
        //    Email aktif TIDAK berubah sebelum dua tahap selesai.
        // ============================================================
        if (!Schema::hasTable('email_change_requests')) {
            Schema::create('email_change_requests', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->string('old_email', 190);
                $t->string('new_email', 190);
                $t->string('old_token_hash', 64)->nullable();
                $t->string('new_token_hash', 64)->nullable();
                $t->timestamp('old_verified_at')->nullable();
                $t->timestamp('new_verified_at')->nullable();
                $t->timestamp('expires_at');
                $t->timestamp('completed_at')->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->string('ip', 64)->nullable();
                $t->timestamps();
                $t->index(['user_id', 'completed_at'], 'ecr_user_idx');
            });
            // Hanya SATU permintaan aktif per pengguna
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS ecr_one_active ON email_change_requests (user_id) WHERE completed_at IS NULL AND cancelled_at IS NULL');
        }

        // 3) RIWAYAT EMAIL — user_id tetap, jejak tidak hilang
        if (!Schema::hasTable('user_email_histories')) {
            Schema::create('user_email_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->string('old_email', 190);
                $t->string('new_email', 190);
                $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->text('reason')->nullable();
                $t->timestamps();
                $t->index(['user_id', 'created_at'], 'ueh_user_idx');
            });
        }

        // ============================================================
        // 4) USERS: dormansi (UC-21), freeze, ganti sandi paksa, jenis akun
        // ============================================================
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'last_login_at'))        $t->timestamp('last_login_at')->nullable();
            if (!Schema::hasColumn('users', 'needs_reverification')) $t->boolean('needs_reverification')->default(false);
            if (!Schema::hasColumn('users', 'frozen_at'))            $t->timestamp('frozen_at')->nullable();
            if (!Schema::hasColumn('users', 'must_change_password')) $t->boolean('must_change_password')->default(false);
            if (!Schema::hasColumn('users', 'customer_type'))        $t->string('customer_type', 20)->nullable();
        });
        DB::statement('CREATE INDEX IF NOT EXISTS users_last_login_idx ON users (last_login_at)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_last_login_idx');
        Schema::table('users', function (Blueprint $t) {
            foreach (['customer_type', 'must_change_password', 'frozen_at', 'needs_reverification', 'last_login_at'] as $c) {
                if (Schema::hasColumn('users', $c)) $t->dropColumn($c);
            }
        });

        Schema::dropIfExists('user_email_histories');
        Schema::dropIfExists('email_change_requests');

        DB::statement('DROP INDEX IF EXISTS pro_reset_token_unique');
        DB::statement('DROP INDEX IF EXISTS pro_identifier_idx');
        Schema::table('password_reset_otps', function (Blueprint $t) {
            if (Schema::hasColumn('password_reset_otps', 'user_id')) $t->dropConstrainedForeignId('user_id');
            foreach (['ip', 'reset_token', 'consumed_at', 'verified_at', 'expires_at', 'attempts', 'otp_hash', 'destination', 'channel', 'identifier'] as $c) {
                if (Schema::hasColumn('password_reset_otps', $c)) $t->dropColumn($c);
            }
        });
    }
};