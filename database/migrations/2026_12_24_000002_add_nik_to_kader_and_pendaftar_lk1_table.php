<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kader', function (Blueprint $table) {
            if (! Schema::hasColumn('kader', 'nik')) {
                $table->string('nik', 20)->nullable()->after('nim')->index();
            }
        });

        Schema::table('pendaftar_lk1', function (Blueprint $table) {
            if (! Schema::hasColumn('pendaftar_lk1', 'nik')) {
                $table->string('nik', 20)->nullable()->after('nim')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kader', function (Blueprint $table) {
            if (Schema::hasColumn('kader', 'nik')) {
                $table->dropColumn('nik');
            }
        });

        Schema::table('pendaftar_lk1', function (Blueprint $table) {
            if (Schema::hasColumn('pendaftar_lk1', 'nik')) {
                $table->dropColumn('nik');
            }
        });
    }
};
