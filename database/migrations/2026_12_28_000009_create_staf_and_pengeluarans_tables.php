<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usaha_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jabatan')->default('Staf Kasir');
            $table->timestamps();

            $table->unique(['usaha_id', 'user_id']);
        });

        Schema::create('pengeluarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->string('kategori', 100);
            $table->string('deskripsi');
            $table->date('tanggal');
            $table->unsignedBigInteger('nominal');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['usaha_id', 'tanggal']);
            $table->index(['usaha_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluarans');
        Schema::dropIfExists('usaha_users');
    }
};
