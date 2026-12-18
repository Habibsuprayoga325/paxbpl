<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ic_indikator', function (Blueprint $table) {
            $table->id();
            $table->string('bidang', 30)->index(); // btq, pedoman, sindikat
            $table->foreignId('materi_id')->nullable()->constrained('materi')->nullOnDelete();
            $table->string('kategori', 160);
            $table->string('judul', 220);
            $table->text('rincian')->nullable();
            $table->string('metode_uji', 255)->nullable();
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('ic_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kader_id')->unique()->constrained('kader')->cascadeOnDelete();
            $table->foreignId('btq_instruktur_id')->constrained('kader')->restrictOnDelete();
            $table->foreignId('pedoman_instruktur_id')->constrained('kader')->restrictOnDelete();
            $table->foreignId('sindikat_materi_id')->constrained('materi')->restrictOnDelete();
            $table->foreignId('sindikat_instruktur_id')->constrained('kader')->restrictOnDelete();
            $table->string('status_btq', 20)->default('belum');
            $table->text('catatan_btq')->nullable();
            $table->string('status_pedoman', 20)->default('belum');
            $table->text('catatan_pedoman')->nullable();
            $table->string('status_sindikat', 20)->default('belum');
            $table->text('catatan_sindikat')->nullable();
            $table->string('status_keseluruhan', 20)->default('belum');
            $table->timestamp('lulus_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ic_penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('ic_pendaftaran')->cascadeOnDelete();
            $table->foreignId('indikator_id')->constrained('ic_indikator')->cascadeOnDelete();
            $table->string('bidang', 30)->index();
            $table->string('status', 20)->default('belum'); // belum, proses, lulus
            $table->text('catatan')->nullable();
            $table->foreignId('dinilai_oleh_kader_id')->nullable()->constrained('kader')->nullOnDelete();
            $table->timestamp('dinilai_at')->nullable();
            $table->timestamps();

            $table->unique(['pendaftaran_id', 'indikator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ic_penilaian');
        Schema::dropIfExists('ic_pendaftaran');
        Schema::dropIfExists('ic_indikator');
    }
};
