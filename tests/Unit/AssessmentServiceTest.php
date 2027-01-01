<?php

namespace Tests\Unit;

use App\Services\AssessmentService;
use PHPUnit\Framework\TestCase;

class AssessmentServiceTest extends TestCase
{
    public function test_weighted_scoring_formula_calculates_accurately(): void
    {
        $service = new AssessmentService();

        // 0.30(94) + 0.30(92) + 0.20(90) + 0.20(92) = 28.2 + 27.6 + 18.0 + 18.4 = 92.2 -> 92
        $skor = $service->hitungSkorTotal(94, 92, 90, 92);
        $this->assertSame(92, $skor);
        $this->assertSame('Sangat Layak', $service->tentukanStatusKelayakan($skor));

        // Batas kategori kelayakan
        $this->assertSame('Sangat Layak', $service->tentukanStatusKelayakan(85));
        $this->assertSame('Cukup Layak', $service->tentukanStatusKelayakan(75));
        $this->assertSame('Perlu Pembinaan', $service->tentukanStatusKelayakan(60));
        $this->assertSame('Risiko Tinggi', $service->tentukanStatusKelayakan(45));
    }
}
