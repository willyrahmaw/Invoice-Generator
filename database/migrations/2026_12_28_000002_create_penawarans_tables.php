<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penawarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->foreignId('klien_id')->nullable()->constrained('kliens')->nullOnDelete();
            $table->foreignId('rekening_usaha_id')->nullable()->constrained('rekening_usahas')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('nomor_penawaran')->nullable();
            $table->string('status')->default('draf');
            $table->date('tanggal_penawaran');
            $table->date('berlaku_hingga');
            $table->string('tipe_diskon')->default('nominal');
            $table->decimal('nilai_diskon', 15, 2)->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('jumlah_diskon')->default(0);
            $table->decimal('tarif_pajak', 5, 2)->default(0);
            $table->unsignedBigInteger('jumlah_pajak')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->text('catatan')->nullable();
            $table->string('template_invoice')->default('klasik-navy');
            $table->string('ttd_path')->nullable();
            $table->string('stempel_path')->nullable();
            $table->string('token_publik')->nullable()->unique();
            $table->boolean('publik_aktif')->default(true);
            $table->json('snapshot_usaha')->nullable();
            $table->json('snapshot_klien')->nullable();
            $table->json('snapshot_rekening')->nullable();
            $table->timestamps();

            $table->unique(['usaha_id', 'nomor_penawaran']);
            $table->index(['usaha_id', 'status']);
        });

        Schema::create('item_penawarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penawaran_id')->constrained('penawarans')->cascadeOnDelete();
            $table->string('deskripsi');
            $table->decimal('jumlah', 10, 2);
            $table->string('satuan')->nullable();
            $table->unsignedBigInteger('harga_satuan');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_penawarans');
        Schema::dropIfExists('penawarans');
    }
};
