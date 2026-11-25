<?php

namespace Tests\Feature\Models;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KodePesananTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_format_kode_krk_yymmdd_xxxx(): void
    {
        Carbon::setTestNow('2026-03-05 10:00:00');

        $pesanan = Pesanan::factory()->create();

        $this->assertSame('KRK-260305-0001', $pesanan->kode);
        $this->assertMatchesRegularExpression('/^KRK-\d{6}-\d{4}$/', $pesanan->kode);
    }

    public function test_nomor_urut_naik_dalam_satu_hari(): void
    {
        Carbon::setTestNow('2026-03-05 10:00:00');

        $kode = Pesanan::factory()->count(3)->create()->pluck('kode')->all();

        $this->assertSame(['KRK-260305-0001', 'KRK-260305-0002', 'KRK-260305-0003'], $kode);
    }

    public function test_nomor_urut_mulai_lagi_dari_0001_di_hari_berikutnya(): void
    {
        Carbon::setTestNow('2026-03-05 23:59:00');
        Pesanan::factory()->count(2)->create();

        Carbon::setTestNow('2026-03-06 00:01:00');
        $besok = Pesanan::factory()->create();

        $this->assertSame('KRK-260306-0001', $besok->kode);
    }

    public function test_kode_yang_diisi_manual_tidak_ditimpa(): void
    {
        $pesanan = Pesanan::factory()->create(['kode' => 'KRK-000000-9999']);

        $this->assertSame('KRK-000000-9999', $pesanan->fresh()->kode);
    }

    public function test_bentrok_kode_diselesaikan_dengan_menghitung_ulang(): void
    {
        Carbon::setTestNow('2026-03-05 10:00:00');
        $user = User::factory()->create();
        $sudahBentrok = false;

        // Boot model lebih dulu supaya listener bawaan Pesanan (pembuat kode) terdaftar sebelum listener di bawah.
        new Pesanan;

        // Mensimulasikan pesanan lain yang menyimpan kode yang sama tepat sebelum insert kita
        // (kondisi balapan saat dua pelanggan checkout bersamaan).
        Pesanan::creating(function (Pesanan $pesanan) use (&$sudahBentrok, $user) {
            if ($sudahBentrok) {
                return;
            }
            $sudahBentrok = true;

            DB::table('pesanan')->insert([
                'kode' => $pesanan->kode,
                'user_id' => $user->id,
                'tipe_layanan' => 'dine_in',
                'total' => 0,
                'status' => 'menunggu_verifikasi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $pesanan = Pesanan::factory()->create(['user_id' => $user->id]);

        // 0001 sudah diambil pesanan "lain", jadi pesanan ini mendapat 0002 dan keduanya tersimpan.
        $this->assertSame('KRK-260305-0002', $pesanan->kode);
        $this->assertSame(2, Pesanan::count());
        $this->assertSame(2, Pesanan::distinct('kode')->count('kode'));
    }
}
