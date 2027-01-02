<?php

namespace App\Services;

class AssessmentService
{
    public const KATEGORI_LIST = [
        'Makanan Berat',
        'Minuman & Kopi',
        'Snack & Oleh-oleh',
        'Frozen Food',
        'Bakery & Pastry',
        'Katering',
    ];

    public const REGULASI_SOP = [
        'halal' => [
            'slug' => 'halal',
            'judul' => 'SOP Sertifikasi Halal BPJPH & MUI',
            'kategori' => 'Legalitas Pangan',
            'ringkasan' => 'Persyaratan sertifikasi halal bagi produk pangan UMKM.',
            'isi_lengkap' => [
                'Bahan baku bersertifikat halal dan tertelusur.',
                'Pemisahan peralatan produksi bahan halal dan non-halal.',
                'Penunjukan Penyelia Halal internal pada unit usaha.',
                'Pengajuan mandiri melalui program SEHATI (Sertifikasi Halal Gratis).',
            ],
        ],
        'pirt' => [
            'slug' => 'pirt',
            'judul' => 'Panduan Izin Edar P-IRT',
            'kategori' => 'Legalitas Pangan',
            'ringkasan' => 'Prosedur izin edar pangan olahan rumah tangga dari Dinas Kesehatan.',
            'isi_lengkap' => [
                'Penyuluhan Keamanan Pangan (PKP) pada Dinas Kesehatan setempat.',
                'Pemeriksaan sarana dapur dan sanitasi ruang pengolahan.',
                'Pendaftaran melalui sistem OSS (Online Single Submission) berbasis risiko.',
                'Pencantuman nomor P-IRT serta tanggal kedaluwarsa pada kemasan.',
            ],
        ],
        'higiene' => [
            'slug' => 'higiene',
            'judul' => 'Standar Higiene & Sanitasi Dapur',
            'kategori' => 'Operasional Dapur',
            'ringkasan' => 'Protokol kebersihan pengolahan pangan guna mencegah kontaminasi.',
            'isi_lengkap' => [
                'Ketersediaan air mengalir dan sabun cuci tangan food-grade.',
                'Penanganan limbah makanan secara tertutup dan terjadwal.',
                'Pengendalian hama pada area penyimpanan bahan baku.',
                'Penggunaan celemek, penutup kepala, dan sarung tangan oleh penjamah makanan.',
            ],
        ],
    ];

    public function hitungSkorTotal(int $higiene, int $keuangan, int $pemasaran, int $operasional): int
    {
        $skor = ($higiene * 0.30) + ($keuangan * 0.30) + ($pemasaran * 0.20) + ($operasional * 0.20);

        return (int) round(max(0, min(100, $skor)));
    }

    public function tentukanStatusKelayakan(int $skorTotal): string
    {
        if ($skorTotal >= 85) {
            return 'Sangat Layak';
        }

        if ($skorTotal >= 70) {
            return 'Cukup Layak';
        }

        if ($skorTotal >= 55) {
            return 'Perlu Pembinaan';
        }

        return 'Risiko Tinggi';
    }
}
