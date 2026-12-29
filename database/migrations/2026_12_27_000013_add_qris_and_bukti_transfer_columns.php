<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usahas', function (Blueprint $table) {
            $table->string('qris_path')->nullable()->after('logo_path');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('bukti_transfer_path')->nullable()->after('template_invoice');
            $table->string('bukti_transfer_catatan', 500)->nullable()->after('bukti_transfer_path');
            $table->timestamp('bukti_transfer_at')->nullable()->after('bukti_transfer_catatan');
        });
    }

    public function down(): void
    {
        Schema::table('usahas', function (Blueprint $table) {
            $table->dropColumn('qris_path');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['bukti_transfer_path', 'bukti_transfer_catatan', 'bukti_transfer_at']);
        });
    }
};
