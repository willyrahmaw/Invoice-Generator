<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_jalans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('klien_id')->nullable()->constrained('kliens')->nullOnDelete();
            $table->string('nomor_surat_jalan');
            $table->string('status')->default('menunggu_kirim');
            $table->date('tanggal_kirim');
            $table->boolean('pakai_kurir')->default(false);
            $table->string('nama_ekspedisi')->nullable();
            $table->string('nama_kurir')->nullable();
            $table->string('no_resi_plat')->nullable();
            $table->text('alamat_tujuan')->nullable();
            $table->text('catatan')->nullable();
            $table->string('ttd_path')->nullable();
            $table->string('stempel_path')->nullable();
            $table->json('snapshot_usaha')->nullable();
            $table->json('snapshot_klien')->nullable();
            $table->timestamps();

            $table->unique(['usaha_id', 'nomor_surat_jalan']);
            $table->index(['usaha_id', 'status']);
        });

        Schema::create('item_surat_jalans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_jalan_id')->constrained('surat_jalans')->cascadeOnDelete();
            $table->string('deskripsi');
            $table->decimal('jumlah', 10, 2);
            $table->string('satuan')->nullable();
            $table->string('keterangan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_surat_jalans');
        Schema::dropIfExists('surat_jalans');
    }
};
