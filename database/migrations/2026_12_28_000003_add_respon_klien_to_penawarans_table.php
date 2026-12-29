<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penawarans', function (Blueprint $table) {
            $table->text('catatan_klien')->nullable()->after('catatan');
            $table->timestamp('direspon_at')->nullable()->after('catatan_klien');
        });
    }

    public function down(): void
    {
        Schema::table('penawarans', function (Blueprint $table) {
            $table->dropColumn(['catatan_klien', 'direspon_at']);
        });
    }
};
