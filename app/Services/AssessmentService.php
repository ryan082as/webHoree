<?php

namespace App\Services;

class AssessmentService
{
    public const KATEGORI_LIST = [
        'Makanan',
        'Minuman',
        'Makanan & Minuman',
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
