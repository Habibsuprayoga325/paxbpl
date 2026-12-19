<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('no_hp', 30)->nullable()->after('email');
            });
        }

        if (! Schema::hasTable('whatsapp_logs')) {
            Schema::create('whatsapp_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('nomor', 30);
                $table->string('provider', 30)->default('log');
                $table->text('pesan');
                $table->string('status', 20)->default('simulasi'); // terkirim, simulasi, gagal, dilewati
                $table->text('respons')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['created_at', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_logs');

        if (Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('no_hp');
            });
        }
    }
};
