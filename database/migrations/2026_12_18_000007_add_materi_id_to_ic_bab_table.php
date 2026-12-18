<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ic_bab', function (Blueprint $table) {
            $table->foreignId('materi_id')->nullable()->after('bidang')->constrained('materi')->nullOnDelete();
        });

        // Rapikan urutan ic_bab (1..N tanpa duplikat) per (bidang, materi_id)
        $semuaBab = DB::table('ic_bab')
            ->orderBy('bidang')
            ->orderBy('materi_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $counterBab = [];
        foreach ($semuaBab as $b) {
            $kunci = $b->bidang.'||'.($b->materi_id ?? 'null');
            $counterBab[$kunci] = ($counterBab[$kunci] ?? 0) + 1;
            DB::table('ic_bab')->where('id', $b->id)->update(['urutan' => $counterBab[$kunci]]);
        }

        // Rapikan urutan ic_indikator (1..N tanpa duplikat) per bab_id
        $semuaInd = DB::table('ic_indikator')
            ->whereNotNull('bab_id')
            ->orderBy('bab_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $counterInd = [];
        foreach ($semuaInd as $ind) {
            $kunci = (string) $ind->bab_id;
            $counterInd[$kunci] = ($counterInd[$kunci] ?? 0) + 1;
            DB::table('ic_indikator')->where('id', $ind->id)->update(['urutan' => $counterInd[$kunci]]);
        }
    }

    public function down(): void
    {
        Schema::table('ic_bab', function (Blueprint $table) {
            $table->dropConstrainedForeignId('materi_id');
        });
    }
};
