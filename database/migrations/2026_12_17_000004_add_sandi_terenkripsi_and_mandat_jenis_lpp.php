<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('sandi_terenkripsi')->nullable()->after('password');
        });

        Schema::table('surat_mandat', function (Blueprint $table) {
            $table->string('jenis_lpp', 120)->nullable()->after('jenjang');
        });
    }

    public function down(): void
    {
        Schema::table('surat_mandat', function (Blueprint $table) {
            $table->dropColumn('jenis_lpp');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sandi_terenkripsi');
        });
    }
};
