<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_lk1', function (Blueprint $table) {
            $table->foreignId('sk_kelulusan_berkas_id')->nullable()->after('data')->constrained('berkas')->nullOnDelete();
            $table->foreignId('berita_acara_berkas_id')->nullable()->after('sk_kelulusan_berkas_id')->constrained('berkas')->nullOnDelete();
            $table->timestamp('penilaian_dikunci_at')->nullable()->after('berita_acara_berkas_id');
        });

        Schema::table('penilaian_lk1', function (Blueprint $table) {
            $table->foreignId('pendaftar_id')->nullable()->after('pengajuan_id')->constrained('pendaftar_lk1')->nullOnDelete();
            $table->decimal('total_nilai', 5, 2)->nullable()->after('nilai');
            $table->boolean('lulus')->default(false)->after('total_nilai');
        });

        Schema::table('agenda', function (Blueprint $table) {
            $table->foreignId('berita_acara_berkas_id')->nullable()->after('lampiran_berkas_id')->constrained('berkas')->nullOnDelete();
            $table->foreignId('pengajuan_lk1_id')->nullable()->after('berita_acara_berkas_id')->constrained('pengajuan_lk1')->nullOnDelete();
            $table->timestamp('absensi_disahkan_at')->nullable()->after('notulensi');
            $table->timestamp('selesai_at')->nullable()->after('absensi_disahkan_at');
        });

        Schema::table('agenda_penerima', function (Blueprint $table) {
            $table->string('status_verifikasi', 20)->nullable()->after('alasan'); // hadir, tidak_hadir, tanpa_kabar
            $table->text('penilaian_kualitatif')->nullable()->after('status_verifikasi');
        });

        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->string('perihal', 160)->nullable()->after('kontak');
            $table->foreignId('berkas_id')->nullable()->after('isi')->constrained('berkas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('berkas_id');
            $table->dropColumn('perihal');
        });

        Schema::table('agenda_penerima', function (Blueprint $table) {
            $table->dropColumn(['status_verifikasi', 'penilaian_kualitatif']);
        });

        Schema::table('agenda', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pengajuan_lk1_id');
            $table->dropConstrainedForeignId('berita_acara_berkas_id');
            $table->dropColumn(['absensi_disahkan_at', 'selesai_at']);
        });

        Schema::table('penilaian_lk1', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pendaftar_id');
            $table->dropColumn(['total_nilai', 'lulus']);
        });

        Schema::table('pengajuan_lk1', function (Blueprint $table) {
            $table->dropConstrainedForeignId('berita_acara_berkas_id');
            $table->dropConstrainedForeignId('sk_kelulusan_berkas_id');
            $table->dropColumn('penilaian_dikunci_at');
        });
    }
};
