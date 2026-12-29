<?php

namespace App\Services;

use App\Enums\TipeDiskon;
use InvalidArgumentException;

class HitungInvoice
{
    /**
     * Hitung subtotal, diskon, pajak, dan total invoice.
     * Urutan: subtotal -> diskon -> pajak dari nilai setelah diskon -> total.
     * Semua nilai uang dibulatkan ke Rupiah terdekat (integer).
     *
     * @param  array<int, array{deskripsi?: string, jumlah: float|int|string, satuan?: string|null, harga_satuan: int|string}>  $items
     * @return array{
     *     items: array<int, array{deskripsi: string, jumlah: float, satuan: string|null, harga_satuan: int, subtotal: int, urutan: int}>,
     *     subtotal: int,
     *     jumlah_diskon: int,
     *     jumlah_pajak: int,
     *     total: int
     * }
     */
    public function hitung(
        array $items,
        TipeDiskon $tipeDiskon = TipeDiskon::Nominal,
        float $nilaiDiskon = 0,
        float $tarifPajak = 0,
    ): array {
        if (count($items) === 0) {
            throw new InvalidArgumentException('Invoice harus memiliki minimal 1 item.');
        }

        $hasilItems = [];
        $subtotal = 0;

        foreach (array_values($items) as $index => $item) {
            $jumlah = (float) ($item['jumlah'] ?? 0);
            $hargaSatuan = (int) round((float) ($item['harga_satuan'] ?? 0));

            if ($jumlah <= 0) {
                throw new InvalidArgumentException('Jumlah item harus lebih dari 0.');
            }

            if ($hargaSatuan < 0) {
                throw new InvalidArgumentException('Harga satuan tidak boleh negatif.');
            }

            $subtotalItem = (int) round($jumlah * $hargaSatuan);
            $subtotal += $subtotalItem;

            $hasilItems[] = [
                'deskripsi' => trim((string) ($item['deskripsi'] ?? '')),
                'jumlah' => round($jumlah, 2),
                'satuan' => isset($item['satuan']) && trim((string) $item['satuan']) !== '' ? trim((string) $item['satuan']) : null,
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotalItem,
                'urutan' => $index,
            ];
        }

        if ($nilaiDiskon < 0) {
            throw new InvalidArgumentException('Nilai diskon tidak boleh negatif.');
        }

        if ($tipeDiskon === TipeDiskon::Persen) {
            if ($nilaiDiskon > 100) {
                throw new InvalidArgumentException('Persentase diskon tidak boleh lebih dari 100%.');
            }
            $jumlahDiskon = (int) round($subtotal * ($nilaiDiskon / 100));
        } else {
            $jumlahDiskon = (int) round($nilaiDiskon);
        }

        if ($jumlahDiskon > $subtotal) {
            throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
        }

        if ($tarifPajak < 0 || $tarifPajak > 100) {
            throw new InvalidArgumentException('Tarif pajak harus berada di antara 0% dan 100%.');
        }

        $dasarPajak = $subtotal - $jumlahDiskon;
        $jumlahPajak = (int) round($dasarPajak * ($tarifPajak / 100));
        $total = $dasarPajak + $jumlahPajak;

        return [
            'items' => $hasilItems,
            'subtotal' => $subtotal,
            'jumlah_diskon' => $jumlahDiskon,
            'jumlah_pajak' => $jumlahPajak,
            'total' => $total,
        ];
    }
}
