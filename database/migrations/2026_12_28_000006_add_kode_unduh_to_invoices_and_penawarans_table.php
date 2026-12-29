<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('kode_unduh', 32)->nullable()->unique()->after('token_publik');
        });

        Schema::table('penawarans', function (Blueprint $table) {
            $table->string('kode_unduh', 32)->nullable()->unique()->after('token_publik');
        });

        foreach (['invoices', 'penawarans'] as $table) {
            DB::table($table)->whereNull('kode_unduh')->orderBy('id')->chunk(100, function ($rows) use ($table): void {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update([
                        'kode_unduh' => Str::random(24),
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('kode_unduh');
        });

        Schema::table('penawarans', function (Blueprint $table) {
            $table->dropColumn('kode_unduh');
        });
    }
};
