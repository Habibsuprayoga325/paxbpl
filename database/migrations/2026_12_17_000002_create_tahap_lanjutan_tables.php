<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel pendukung untuk Tahap 2–5 (LK I, Agenda, Surat Mandat, Riwayat Pengelolaan, Surat Masuk)
 * disiapkan sejak awal dengan Foreign Key eksplisit ke tabel berkas & kader agar evolusi skema stabil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_lk1', function (Blueprint $table) {
            $table->id();
            $table->foreignId('komisariat_id')->constrained('komisariat')->restrictOnDelete();
            $table->string('status', 30)->default('ajuan')->index();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('tempat')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });

        Schema::create('dokumen_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_lk1')->cascadeOnDelete();
            $table->unsignedTinyInteger('tahap'); // 1..7
            $table->string('jenis', 60);
            $table->foreignId('berkas_id')->constrained('berkas')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('riwayat_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_lk1')->cascadeOnDelete();
            $table->string('aksi');
            $table->text('keterangan')->nullable();
            $table->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('sk_lk1', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_lk1')->cascadeOnDelete();
            $table->string('jenis', 20); // mot, screener
            $table->string('nomor', 80);
            $table->foreignId('pdf_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->foreignId('docx_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->json('anggota');
            $table->timestamps();
        });

        Schema::create('pendaftar_lk1', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 40)->unique();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_lk1')->cascadeOnDelete();
            $table->foreignId('komisariat_id')->nullable()->constrained('komisariat')->nullOnDelete();
            $table->foreignId('kader_id')->nullable()->constrained('kader')->nullOnDelete();
            $table->string('nama');
            $table->string('nim', 60);
            $table->string('jenis_kelamin', 1);
            $table->string('hp', 40);
            $table->text('alamat')->nullable();
            $table->string('jurusan')->nullable();
            $table->string('fakultas')->nullable();
            $table->string('kampus')->nullable();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->text('alasan_tolak')->nullable();
            $table->timestamps();

            $table->unique(['pengajuan_id', 'nim']);
        });

        Schema::create('penilaian_lk1', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_lk1')->cascadeOnDelete();
            $table->string('peserta_key', 60);
            $table->foreignId('kader_id')->nullable()->constrained('kader')->nullOnDelete();
            $table->json('nilai');
            $table->json('kualitatif')->nullable();
            $table->timestamp('dikunci_at')->nullable();
            $table->timestamps();

            $table->unique(['pengajuan_id', 'peserta_key']);
        });

        Schema::create('agenda', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 40);
            $table->string('sub');
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->date('tanggal')->index();
            $table->string('jam_mulai', 10);
            $table->string('jam_selesai', 10);
            $table->string('tempat');
            $table->boolean('minta_konfirmasi')->default(true);
            $table->string('status', 20)->default('terbit')->index();
            $table->text('catatan_tinjau')->nullable();
            $table->foreignId('pembuat_id')->constrained('users')->restrictOnDelete();
            $table->string('pembuat_role', 30);
            $table->foreignId('pemateri_kader_id')->nullable()->constrained('kader')->nullOnDelete();
            $table->json('pemateri_lain')->nullable();
            $table->json('sasaran');
            $table->foreignId('lampiran_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->json('absensi')->nullable();
            $table->json('notulensi')->nullable();
            $table->timestamps();
        });

        Schema::create('agenda_penerima', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->constrained('agenda')->cascadeOnDelete();
            $table->string('penerima_key', 60);
            $table->foreignId('kader_id')->nullable()->constrained('kader')->cascadeOnDelete();
            $table->string('konfirmasi', 20)->nullable();
            $table->text('alasan')->nullable();
            $table->timestamp('dikonfirmasi_at')->nullable();

            $table->unique(['agenda_id', 'penerima_key']);
        });

        Schema::create('surat_mandat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kader_id')->constrained('kader')->cascadeOnDelete();
            $table->string('jenjang', 20); // LK II, SC
            $table->string('penyelenggara');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 20)->default('menunggu');
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('diputus_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputus_at')->nullable();
            $table->timestamps();
        });

        Schema::create('riwayat_pengelolaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kader_id')->constrained('kader')->cascadeOnDelete();
            $table->string('jenjang', 20);
            $table->string('pelaksana');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('peran', 30); // Koordinator, Anggota, Screener
            $table->foreignId('sk_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 20)->default('menunggu');
            $table->text('keterangan')->nullable();
            $table->string('sumber', 30)->default('instruktur');
            $table->timestamps();
        });

        Schema::create('surat_masuk', function (Blueprint $table) {
            $table->id();
            $table->string('dari');
            $table->string('kontak');
            $table->text('isi');
            $table->string('status', 30)->default('baru');
            $table->text('catatan')->nullable();
            $table->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditindak_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_masuk');
        Schema::dropIfExists('riwayat_pengelolaan');
        Schema::dropIfExists('surat_mandat');
        Schema::dropIfExists('agenda_penerima');
        Schema::dropIfExists('agenda');
        Schema::dropIfExists('penilaian_lk1');
        Schema::dropIfExists('pendaftar_lk1');
        Schema::dropIfExists('sk_lk1');
        Schema::dropIfExists('riwayat_tahap');
        Schema::dropIfExists('dokumen_tahap');
        Schema::dropIfExists('pengajuan_lk1');
    }
};
