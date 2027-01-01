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
            'ringkasan' => 'Kewajiban sertifikasi halal untuk seluruh produk makanan dan minuman UMKM.',
            'isi_lengkap' => [
                'Penggunaan bahan baku yang bersertifikat halal dan tertelusur.',
                'Pemisahan alat produksi antara bahan halal dan non-halal.',
                'Penunjukan Penyelia Halal internal pada usaha kuliner.',
                'Pengajuan mandiri melalui program SEHATI (Sertifikasi Halal Gratis).',
            ],
        ],
        'pirt' => [
            'slug' => 'pirt',
            'judul' => 'Panduan Pengurusan Izin Edar P-IRT',
            'kategori' => 'Legalitas Pangan',
            'ringkasan' => 'Izin edar pangan olahan skala rumah tangga dari Dinas Kesehatan.',
            'isi_lengkap' => [
                'Mengikuti Penyuluhan Keamanan Pangan (PKP) di Dinas Kesehatan setempat.',
                'Pemeriksaan sarana dapur dan sanitasi tempat pengolahan.',
                'Pendaftaran melalui sistem OSS (Online Single Submission) berbasis risiko.',
                'Pencantuman nomor registrasi P-IRT dan tanggal kedaluwarsa pada kemasan.',
            ],
        ],
        'higiene' => [
            'slug' => 'higiene',
            'judul' => 'Standar Higiene & Sanitasi Dapur Kuliner',
            'kategori' => 'Operasional Dapur',
            'ringkasan' => 'Protokol kebersihan lingkungan pengolahan makanan untuk mencegah kontaminasi.',
            'isi_lengkap' => [
                'Ketersediaan air bersih mengalir dan sabun cuci tangan food-grade.',
                'Penanganan sampah sisa makanan (food waste) tertutup dan rutin dibuang.',
                'Pengendalian hama (serangga/tikus) di area penyimpanan bahan baku.',
                'Penjamah makanan wajib mengenakan celemek, penutup kepala, dan sarung tangan.',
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
