<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->string('nama');
            $table->string('satuan', 50)->nullable();
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->string('deskripsi', 500)->nullable();
            $table->timestamps();

            $table->index(['usaha_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produks');
    }
};
