<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('usaha_aktif_id')->nullable()->after('role')->constrained('usahas')->nullOnDelete();
        });

        // Set usaha_aktif_id awal untuk pengguna yang sudah memiliki usaha
        $usahas = DB::table('usahas')->orderBy('id')->get(['id', 'user_id']);
        foreach ($usahas as $usaha) {
            DB::table('users')
                ->where('id', $usaha->user_id)
                ->whereNull('usaha_aktif_id')
                ->update(['usaha_aktif_id' => $usaha->id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('usaha_aktif_id');
        });
    }
};
