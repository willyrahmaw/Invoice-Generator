<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_berulangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->foreignId('klien_id')->constrained('kliens')->cascadeOnDelete();
            $table->string('judul');
            $table->string('frekuensi', 20)->default('bulanan'); // mingguan | bulanan
            $table->date('tanggal_berikutnya');
            $table->timestamp('terakhir_dibuat_pada')->nullable();
            $table->boolean('otomatis_terbit')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('template_invoice', 60)->default('klasik-navy');
            $table->text('catatan')->nullable();
            $table->json('items_json');
            $table->timestamps();

            $table->index(['is_active', 'tanggal_berikutnya']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_berulangs');
    }
};
