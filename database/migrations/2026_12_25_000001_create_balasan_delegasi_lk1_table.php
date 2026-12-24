<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balasan_delegasi_lk1', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_lk1')->cascadeOnDelete();
            $table->foreignId('komisariat_pengirim_id')->constrained('komisariat')->cascadeOnDelete();
            $table->json('kader_ids')->nullable();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamp('dikirim_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pengajuan_id', 'komisariat_pengirim_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balasan_delegasi_lk1');
    }
};
