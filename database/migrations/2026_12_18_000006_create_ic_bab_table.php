<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ic_bab', function (Blueprint $table) {
            $table->id();
            $table->string('bidang', 30)->index(); // btq, pedoman, sindikat
            $table->string('nama', 180);
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('ic_indikator', function (Blueprint $table) {
            $table->foreignId('bab_id')->nullable()->after('bidang')->constrained('ic_bab')->cascadeOnDelete();
        });

        // Backfill data ic_bab dari ic_indikator yang sudah ada sambil mempertahankan urutan Bab per bidang
        $indikatorLama = DB::table('ic_indikator')
            ->orderBy('bidang')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $babMap = [];
        $urutanPerBidang = [];
        $urutanIndPerBab = [];

        foreach ($indikatorLama as $row) {
            $bidang = (string) $row->bidang;
            $kategori = trim((string) $row->kategori) ?: 'Bab Umum';
            $kunci = $bidang.'||'.$kategori;

            if (! isset($babMap[$kunci])) {
                $urutanPerBidang[$bidang] = ($urutanPerBidang[$bidang] ?? 0) + 1;
                $babId = DB::table('ic_bab')->insertGetId([
                    'bidang' => $bidang,
                    'nama' => $kategori,
                    'urutan' => $urutanPerBidang[$bidang],
                    'aktif' => true,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
                $babMap[$kunci] = $babId;
            }

            $babId = $babMap[$kunci];
            $urutanIndPerBab[$babId] = ($urutanIndPerBab[$babId] ?? 0) + 1;

            DB::table('ic_indikator')
                ->where('id', $row->id)
                ->update([
                    'bab_id' => $babId,
                    'urutan' => $urutanIndPerBab[$babId],
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('ic_indikator', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bab_id');
        });
        Schema::dropIfExists('ic_bab');
    }
};
