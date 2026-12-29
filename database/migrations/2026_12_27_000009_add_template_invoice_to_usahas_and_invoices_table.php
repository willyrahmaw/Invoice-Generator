<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usahas', function (Blueprint $table) {
            $table->string('template_invoice', 60)->default('klasik-navy')->after('tarif_pajak_default');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('template_invoice', 60)->default('klasik-navy')->after('ttd_path');
        });
    }

    public function down(): void
    {
        Schema::table('usahas', function (Blueprint $table) {
            $table->dropColumn('template_invoice');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('template_invoice');
        });
    }
};
