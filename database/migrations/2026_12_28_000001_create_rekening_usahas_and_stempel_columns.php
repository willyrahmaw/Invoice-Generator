<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekening_usahas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->string('nama_bank');
            $table->string('no_rekening');
            $table->string('atas_nama_rekening')->nullable();
            $table->boolean('is_utama')->default(false);
            $table->timestamps();
        });

        Schema::table('usahas', function (Blueprint $table) {
            $table->string('stempel_path')->nullable()->after('ttd_path');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('rekening_usaha_id')->nullable()->after('klien_id')->constrained('rekening_usahas')->nullOnDelete();
            $table->string('stempel_path')->nullable()->after('ttd_path');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rekening_usaha_id');
            $table->dropColumn('stempel_path');
        });

        Schema::table('usahas', function (Blueprint $table) {
            $table->dropColumn('stempel_path');
        });

        Schema::dropIfExists('rekening_usahas');
    }
};
