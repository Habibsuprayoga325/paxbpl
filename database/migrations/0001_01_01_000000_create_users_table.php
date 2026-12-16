<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komisariat', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nomor')->unique(); // dipakai untuk username kom[nomor].bekasi
            $table->string('nama')->unique();
            $table->string('kampus')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_asli');
            $table->string('disk', 40)->default('private_docs');
            $table->string('path')->unique(); // relatif terhadap disk, mis. 2026/12/<uuid>.pdf
            $table->string('mime', 120);
            $table->unsignedBigInteger('ukuran');
            $table->string('sha256', 64)->nullable()->index();
            $table->unsignedBigInteger('diunggah_oleh')->nullable();
            $table->timestamps();
        });

        Schema::create('kader', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->index();
            $table->string('nim', 60)->nullable()->unique();
            $table->string('jenis_kelamin', 1); // L / P
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->string('hp', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('kampus')->nullable();
            $table->string('fakultas')->nullable();
            $table->string('jurusan')->nullable();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->string('status', 20)->default('aktif'); // aktif, nonaktif, alumni
            $table->foreignId('foto_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->foreignId('komisariat_id')->constrained('komisariat')->restrictOnDelete();
            $table->boolean('is_instruktur')->default(false)->index();
            $table->boolean('instruktur_aktif')->default(false);
            $table->text('instruktur_keterangan')->nullable();
            $table->timestamps();

            $table->index('komisariat_id');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 60)->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->string('role', 30)->index(); // super_admin, admin_pa, admin_bpl, komisariat, kader
            $table->string('nama');
            $table->boolean('aktif')->default(true);
            $table->boolean('wajib_ganti_sandi')->default(true);
            $table->unsignedInteger('session_version')->default(1);
            $table->foreignId('kader_id')->nullable()->unique()->constrained('kader')->nullOnDelete();
            $table->foreignId('komisariat_id')->nullable()->unique()->constrained('komisariat')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::table('berkas', function (Blueprint $table) {
            $table->foreign('diunggah_oleh')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::table('berkas', function (Blueprint $table) {
            $table->dropForeign(['diunggah_oleh']);
        });
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('kader');
        Schema::dropIfExists('berkas');
        Schema::dropIfExists('komisariat');
    }
};
