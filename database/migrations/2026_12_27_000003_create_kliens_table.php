<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kliens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->string('nama');
            $table->string('perusahaan')->nullable();
            $table->string('email')->nullable();
            $table->string('telepon', 50)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();

            $table->index(['usaha_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kliens');
    }
};
