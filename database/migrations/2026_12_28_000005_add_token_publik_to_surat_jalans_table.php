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
        Schema::table('surat_jalans', function (Blueprint $table) {
            $table->string('token_publik')->nullable()->unique()->after('nomor_surat_jalan');
        });

        // Isi token_publik untuk data existing yang belum memilikinya
        foreach (['invoices', 'penawarans', 'surat_jalans'] as $table) {
            DB::table($table)->whereNull('token_publik')->orderBy('id')->chunk(100, function ($rows) use ($table): void {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update([
                        'token_publik' => Str::random(32),
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('surat_jalans', function (Blueprint $table) {
            $table->dropColumn('token_publik');
        });
    }
};
