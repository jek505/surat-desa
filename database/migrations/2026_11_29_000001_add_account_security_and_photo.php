<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Foto profil warga (storage privat, disimpan ulang 256x256 JPEG).
            $table->string('photo_path')->nullable()->after('nik_hash');
            // Kata sandi sementara dari petugas hanya berlaku 24 jam.
            $table->timestamp('temporary_password_expires_at')->nullable()->after('must_change_password');
        });

        Schema::table('saved_persons', function (Blueprint $table) {
            // Pemilik akun menyatakan orang ini sudah mengizinkan datanya disimpan (UU PDP).
            $table->timestamp('consent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'temporary_password_expires_at']);
        });
        Schema::table('saved_persons', function (Blueprint $table) {
            $table->dropColumn('consent_at');
        });
    }
};
