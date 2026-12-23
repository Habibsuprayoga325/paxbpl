<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_masuk', 'berkas_balasan_id')) {
                $table->foreignId('berkas_balasan_id')
                    ->nullable()
                    ->after('berkas_id')
                    ->constrained('berkas')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('surat_masuk', 'balasan_dikirim_at')) {
                $table->timestamp('balasan_dikirim_at')->nullable()->after('ditindak_at');
            }
            if (! Schema::hasColumn('surat_masuk', 'balasan_saluran')) {
                $table->string('balasan_saluran', 60)->nullable()->after('balasan_dikirim_at');
            }
            if (! Schema::hasColumn('surat_masuk', 'balasan_status')) {
                $table->string('balasan_status', 30)->nullable()->after('balasan_saluran');
            }
            if (! Schema::hasColumn('surat_masuk', 'balasan_detail')) {
                $table->text('balasan_detail')->nullable()->after('balasan_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            if (Schema::hasColumn('surat_masuk', 'berkas_balasan_id')) {
                $table->dropConstrainedForeignId('berkas_balasan_id');
            }
            foreach (['balasan_dikirim_at', 'balasan_saluran', 'balasan_status', 'balasan_detail'] as $col) {
                if (Schema::hasColumn('surat_masuk', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
