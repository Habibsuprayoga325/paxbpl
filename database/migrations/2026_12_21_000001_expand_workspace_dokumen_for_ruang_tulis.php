<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspace_dokumen', function (Blueprint $table) {
            $table->string('unit', 24)->default('bpl')->after('jenis')->index();
            $table->string('nomor_surat', 120)->nullable()->after('judul')->index();
            $table->date('tanggal_surat')->nullable()->after('nomor_surat')->index();
            $table->string('penanda_tangan', 180)->nullable()->after('tanggal_surat');
            $table->string('status_surat', 20)->default('draf')->after('penanda_tangan')->index();
            $table->foreignId('created_by')->nullable()->after('updated_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workspace_dokumen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn([
                'unit',
                'nomor_surat',
                'tanggal_surat',
                'penanda_tangan',
                'status_surat',
            ]);
        });
    }
};
