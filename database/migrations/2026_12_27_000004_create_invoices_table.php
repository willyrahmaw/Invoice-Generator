<?php

use App\Enums\StatusInvoice;
use App\Enums\TipeDiskon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->foreignId('klien_id')->nullable()->constrained('kliens')->nullOnDelete();
            $table->string('nomor_invoice', 50)->nullable();
            $table->string('status', 30)->default(StatusInvoice::Draf->value);
            $table->date('tanggal_terbit')->nullable();
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->string('token_publik', 64)->nullable()->unique();
            $table->boolean('publik_aktif')->default(true);
            $table->string('tipe_diskon', 20)->default(TipeDiskon::Nominal->value);
            $table->decimal('nilai_diskon', 15, 2)->default(0);
            $table->decimal('tarif_pajak', 5, 2)->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('jumlah_diskon')->default(0);
            $table->unsignedBigInteger('jumlah_pajak')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->text('catatan')->nullable();
            $table->string('ttd_path')->nullable();
            $table->json('snapshot_usaha')->nullable();
            $table->json('snapshot_klien')->nullable();
            $table->json('snapshot_rekening')->nullable();
            $table->timestamps();

            $table->unique(['usaha_id', 'nomor_invoice']);
            $table->index(['usaha_id', 'status', 'tanggal_jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
