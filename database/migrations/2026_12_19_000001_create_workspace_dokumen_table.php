<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 30)->index(); // sk_mot, sk_screener, surat_mandat, berita_acara
            $table->string('sumber_tipe', 30)->default('template'); // template, sk_lk1, surat_mandat, agenda, pengajuan_lk1
            $table->unsignedBigInteger('sumber_id')->default(0); // 0 = template baku Super Admin
            $table->string('judul', 220);
            $table->json('konten');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['jenis', 'sumber_tipe', 'sumber_id'], 'workspace_dokumen_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_dokumen');
    }
};
