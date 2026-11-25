<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    public function test_memformat_dengan_pemisah_ribuan_titik(): void
    {
        $this->assertSame('Rp 25.000', rupiah(25000));
        $this->assertSame('Rp 1.250.000', rupiah(1250000));
    }

    public function test_nol_dan_angka_kecil(): void
    {
        $this->assertSame('Rp 0', rupiah(0));
        $this->assertSame('Rp 500', rupiah(500));
    }

    public function test_angka_negatif_memakai_tanda_minus_di_depan(): void
    {
        $this->assertSame('-Rp 5.000', rupiah(-5000));
    }
}
