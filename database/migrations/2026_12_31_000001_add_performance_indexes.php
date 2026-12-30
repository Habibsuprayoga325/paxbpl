<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_penerima', function (Blueprint $table) {
            $table->index('kader_id', 'agenda_penerima_kader_id_idx');
            $table->index('penerima_key', 'agenda_penerima_key_idx');
        });

        Schema::table('notifikasi', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'notifikasi_user_created_idx');
        });

        Schema::table('kader', function (Blueprint $table) {
            $table->index(['komisariat_id', 'status'], 'kader_komisariat_status_idx');
            $table->index(['is_instruktur', 'instruktur_aktif'], 'kader_instruktur_aktif_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['aktif', 'role'], 'users_aktif_role_idx');
        });

        Schema::table('agenda', function (Blueprint $table) {
            $table->index(['status', 'tanggal'], 'agenda_status_tanggal_idx');
            $table->index('pembuat_id', 'agenda_pembuat_id_idx');
            $table->index('pemateri_kader_id', 'agenda_pemateri_kader_id_idx');
        });

        Schema::table('pengajuan_lk1', function (Blueprint $table) {
            $table->index(['komisariat_id', 'status'], 'pengajuan_lk1_komisariat_status_idx');
        });

        Schema::table('surat_mandat', function (Blueprint $table) {
            $table->index(['status', 'jenjang'], 'surat_mandat_status_jenjang_idx');
            $table->index('kader_id', 'surat_mandat_kader_id_idx');
        });

        Schema::table('riwayat_pengelolaan', function (Blueprint $table) {
            $table->index('status', 'riwayat_pengelolaan_status_idx');
        });

        Schema::table('sertifikat', function (Blueprint $table) {
            $table->index('jenjang', 'sertifikat_jenjang_idx');
        });
    }

    public function down(): void
    {
        Schema::table('agenda_penerima', function (Blueprint $table) {
            $table->dropIndex('agenda_penerima_kader_id_idx');
            $table->dropIndex('agenda_penerima_key_idx');
        });

        Schema::table('notifikasi', function (Blueprint $table) {
            $table->dropIndex('notifikasi_user_created_idx');
        });

        Schema::table('kader', function (Blueprint $table) {
            $table->dropIndex('kader_komisariat_status_idx');
            $table->dropIndex('kader_instruktur_aktif_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_aktif_role_idx');
        });

        Schema::table('agenda', function (Blueprint $table) {
            $table->dropIndex('agenda_status_tanggal_idx');
            $table->dropIndex('agenda_pembuat_id_idx');
            $table->dropIndex('agenda_pemateri_kader_id_idx');
        });

        Schema::table('pengajuan_lk1', function (Blueprint $table) {
            $table->dropIndex('pengajuan_lk1_komisariat_status_idx');
        });

        Schema::table('surat_mandat', function (Blueprint $table) {
            $table->dropIndex('surat_mandat_status_jenjang_idx');
            $table->dropIndex('surat_mandat_kader_id_idx');
        });

        Schema::table('riwayat_pengelolaan', function (Blueprint $table) {
            $table->dropIndex('riwayat_pengelolaan_status_idx');
        });

        Schema::table('sertifikat', function (Blueprint $table) {
            $table->dropIndex('sertifikat_jenjang_idx');
        });
    }
};
