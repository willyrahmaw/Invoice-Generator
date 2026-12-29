<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_websites', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aplikasi')->default('InvoiceUsaha');
            $table->string('tagline')->nullable();
            $table->string('email_admin')->nullable();
            $table->string('telepon_admin', 50)->nullable();
            $table->string('whatsapp_admin', 50)->nullable();
            $table->text('alamat_kantor')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('footer_teks')->nullable();
            $table->boolean('registrasi_terbuka')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_websites');
    }
};
