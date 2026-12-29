<?php

namespace App\Enums;

enum TemplateInvoice: string
{
    // Klasik
    case KlasikNavy = 'klasik-navy';
    case KlasikHitam = 'klasik-hitam';
    case KlasikBiruTua = 'klasik-biru-tua';
    case KlasikHijauBotol = 'klasik-hijau-botol';
    case KlasikMerahMarun = 'klasik-merah-marun';

    // Elegan
    case EleganEmas = 'elegan-emas';
    case EleganPerak = 'elegan-perak';
    case EleganUnguRoyal = 'elegan-ungu-royal';
    case EleganCoklatKopi = 'elegan-coklat-kopi';
    case EleganRoseGold = 'elegan-rose-gold';

    // Modern
    case ModernSlate = 'modern-slate';
    case ModernIndigo = 'modern-indigo';
    case ModernTeal = 'modern-teal';
    case ModernKobalt = 'modern-kobalt';
    case ModernGrafit = 'modern-grafit';

    // Minimalis
    case MinimalisPutih = 'minimalis-putih';
    case MinimalisAbu = 'minimalis-abu';
    case MinimalisKrem = 'minimalis-krem';
    case MinimalisPasir = 'minimalis-pasir';
    case MinimalisEs = 'minimalis-es';

    // Kreatif
    case KreatifOranye = 'kreatif-oranye';
    case KreatifPlum = 'kreatif-plum';
    case KreatifMint = 'kreatif-mint';
    case KreatifKoral = 'kreatif-koral';
    case KreatifMustard = 'kreatif-mustard';

    // Korporat
    case KorporatBaja = 'korporat-baja';
    case KorporatSafir = 'korporat-safir';
    case KorporatHutan = 'korporat-hutan';
    case KorporatBurgundy = 'korporat-burgundy';
    case KorporatTengahMalam = 'korporat-tengah-malam';

    /**
     * @return array{
     *     kode: string,
     *     nama: string,
     *     kategori: string,
     *     utama: string,
     *     aksen: string,
     *     header_bg: string,
     *     header_text: string,
     *     tabel_bg: string,
     *     tabel_text: string,
     *     gaya_header: string,
     *     gaya_tabel: string,
     *     tata_letak: string
     * }
     */
    public function konfigurasi(): array
    {
        $meta = match ($this) {
            self::KlasikNavy => ['Klasik Navy', 'Klasik', '#0F172A', '#B8975A', 'garis_atas', 'solid', 'klasik'],
            self::KlasikHitam => ['Klasik Monokrom', 'Klasik', '#18181B', '#71717A', 'garis_atas', 'solid', 'klasik'],
            self::KlasikBiruTua => ['Biru Samudra', 'Klasik', '#1E3A8A', '#60A5FA', 'terpisah', 'zebra', 'korporat-grid'],
            self::KlasikHijauBotol => ['Hijau Zamrud', 'Klasik', '#064E3B', '#34D399', 'garis_atas', 'zebra', 'eksekutif'],
            self::KlasikMerahMarun => ['Marun Formal', 'Klasik', '#7F1D1D', '#F87171', 'terpisah', 'kotak', 'korporat-grid'],

            self::EleganEmas => ['Emas Eksekutif', 'Elegan', '#1C1917', '#B8975A', 'blok', 'garis_bawah', 'eksekutif'],
            self::EleganPerak => ['Perak Platinum', 'Elegan', '#334155', '#94A3B8', 'kartu', 'garis_bawah', 'minimalis'],
            self::EleganUnguRoyal => ['Ungu Royal', 'Elegan', '#4C1D95', '#C084FC', 'blok', 'zebra', 'modern-split'],
            self::EleganCoklatKopi => ['Coklat Espresso', 'Elegan', '#451A03', '#D97706', 'garis_kiri', 'garis_bawah', 'eksekutif'],
            self::EleganRoseGold => ['Rose Gold', 'Elegan', '#881337', '#FDA4AF', 'kartu', 'garis_bawah', 'kreatif-kartu'],

            self::ModernSlate => ['Modern Slate', 'Modern', '#0F172A', '#38BDF8', 'blok', 'solid', 'modern-split'],
            self::ModernIndigo => ['Indigo Digital', 'Modern', '#312E81', '#818CF8', 'kartu', 'zebra', 'kreatif-kartu'],
            self::ModernTeal => ['Teal Segar', 'Modern', '#115E59', '#2DD4BF', 'blok', 'solid', 'modern-split'],
            self::ModernKobalt => ['Biru Kobalt', 'Modern', '#1D4ED8', '#93C5FD', 'garis_kiri', 'zebra', 'kreatif-kartu'],
            self::ModernGrafit => ['Grafit Studio', 'Modern', '#27272A', '#A1A1AA', 'blok', 'kotak', 'korporat-grid'],

            self::MinimalisPutih => ['Minimalis Bersih', 'Minimalis', '#0F172A', '#CBD5E1', 'terpisah', 'garis_bawah', 'minimalis'],
            self::MinimalisAbu => ['Abu Lembut', 'Minimalis', '#475569', '#E2E8F0', 'garis_atas', 'garis_bawah', 'minimalis'],
            self::MinimalisKrem => ['Kertas Krem', 'Minimalis', '#292524', '#D6D3D1', 'kartu', 'garis_bawah', 'eksekutif'],
            self::MinimalisPasir => ['Pasir Hangat', 'Minimalis', '#78350F', '#FDE68A', 'garis_kiri', 'garis_bawah', 'minimalis'],
            self::MinimalisEs => ['Biru Es', 'Minimalis', '#0C4A6E', '#BAE6FD', 'terpisah', 'garis_bawah', 'minimalis'],

            self::KreatifOranye => ['Senja Oranye', 'Kreatif', '#9A3412', '#FB923C', 'blok', 'zebra', 'kreatif-kartu'],
            self::KreatifPlum => ['Plum Kreatif', 'Kreatif', '#701A75', '#E879F9', 'kartu', 'solid', 'kreatif-kartu'],
            self::KreatifMint => ['Mint Tropis', 'Kreatif', '#065F46', '#6EE7B7', 'garis_kiri', 'zebra', 'modern-split'],
            self::KreatifKoral => ['Koral Hangat', 'Kreatif', '#9F1239', '#FB7185', 'blok', 'garis_bawah', 'modern-split'],
            self::KreatifMustard => ['Kuning Mustard', 'Kreatif', '#713F12', '#FACC15', 'garis_kiri', 'kotak', 'kreatif-kartu'],

            self::KorporatBaja => ['Baja Korporat', 'Korporat', '#1E293B', '#64748B', 'blok', 'kotak', 'korporat-grid'],
            self::KorporatSafir => ['Biru Safir', 'Korporat', '#1E40AF', '#3B82F6', 'garis_atas', 'kotak', 'korporat-grid'],
            self::KorporatHutan => ['Hijau Hutan', 'Korporat', '#14532D', '#22C55E', 'blok', 'solid', 'korporat-grid'],
            self::KorporatBurgundy => ['Burgundy Eksekutif', 'Korporat', '#450A0A', '#B8975A', 'garis_atas', 'solid', 'klasik'],
            self::KorporatTengahMalam => ['Tengah Malam', 'Korporat', '#020617', '#B8975A', 'kartu', 'solid', 'eksekutif'],
        };

        [$nama, $kategori, $utama, $aksen, $gayaHeader, $gayaTabel, $tataLetak] = $meta;

        return [
            'kode' => $this->value,
            'nama' => $nama,
            'kategori' => $kategori,
            'utama' => $utama,
            'aksen' => $aksen,
            'header_bg' => $gayaHeader === 'blok' ? $utama : ($gayaHeader === 'kartu' ? '#F8FAFC' : '#FFFFFF'),
            'header_text' => $gayaHeader === 'blok' ? '#FFFFFF' : '#0F172A',
            'tabel_bg' => $gayaTabel === 'garis_bawah' ? '#F8FAFC' : $utama,
            'tabel_text' => $gayaTabel === 'garis_bawah' ? '#0F172A' : '#FFFFFF',
            'gaya_header' => $gayaHeader,
            'gaya_tabel' => $gayaTabel,
            'tata_letak' => $tataLetak,
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function petaKonfigurasi(): array
    {
        $peta = [];
        foreach (self::cases() as $case) {
            $peta[$case->value] = $case->konfigurasi();
        }

        return $peta;
    }
}
