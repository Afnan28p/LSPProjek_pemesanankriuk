<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use App\Support\CerminFirebase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FirebaseCerminTest extends TestCase
{
    use RefreshDatabase;

    private string $berkasKunci = 'storage/framework/testing/firebase-uji.json';

    protected function tearDown(): void
    {
        File::delete(base_path($this->berkasKunci));
        parent::tearDown();
    }

    /** Menyalakan cermin dengan kunci RSA buatan sendiri (bukan kunci asli) dan Firebase palsu. */
    private function nyalakanCermin(int $statusFirestore = 200, array $isiFirestore = []): void
    {
        $pem = $this->buatKunciRsa();

        File::ensureDirectoryExists(dirname(base_path($this->berkasKunci)));
        File::put(base_path($this->berkasKunci), json_encode([
            'client_email' => 'uji@kriuk-uji.iam.gserviceaccount.com',
            'private_key' => $pem,
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));

        config(['firebase.cermin' => true, 'firebase.project_id' => 'proyek-uji', 'firebase.credentials' => $this->berkasKunci]);
        Cache::forget('firebase.token');

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token-uji']),
            'firestore.googleapis.com/*' => Http::response($isiFirestore, $statusFirestore),
        ]);
    }

    /** PHP di Windows sering tanpa openssl.cnf bawaan, jadi dicoba juga berkas konfigurasi yang ikut paket PHP. */
    private function buatKunciRsa(): string
    {
        $pilihan = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $kunci = @openssl_pkey_new($pilihan);

        if ($kunci === false) {
            $cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
            $kunci = is_file($cnf) ? @openssl_pkey_new($pilihan + ['config' => $cnf]) : false;
            $pilihan += ['config' => $cnf];
        }

        if ($kunci === false) {
            $this->markTestSkipped('OpenSSL tidak bisa membuat kunci RSA uji di mesin ini (openssl.cnf tidak ditemukan).');
        }

        openssl_pkey_export($kunci, $pem, null, $pilihan);

        return $pem;
    }

    /** Permintaan ke Firestore dengan metode tertentu, hanya untuk satu koleksi (kategori ikut tersalin saat menu dibuat). */
    private function permintaanFirestore(string $metode, string $koleksi)
    {
        return Http::recorded(fn (Request $r) => $r->method() === $metode && str_contains($r->url(), "/documents/{$koleksi}/"));
    }

    public function test_cermin_mati_tidak_menghubungi_firebase(): void
    {
        Http::fake();

        Menu::factory()->create();

        Http::assertNothingSent();
    }

    public function test_menu_baru_disalin_ke_firestore_dengan_token_dan_tipe_nilai(): void
    {
        $this->nyalakanCermin();

        $menu = Menu::factory()->create(['nama' => 'Ayam Uji', 'harga' => 25000]);

        $kirim = $this->permintaanFirestore('PATCH', 'menu');
        $this->assertCount(1, $kirim);

        [$permintaan] = $kirim->first();
        $this->assertStringContainsString("/projects/proyek-uji/databases/(default)/documents/menu/{$menu->id}", $permintaan->url());
        $this->assertSame('Bearer token-uji', $permintaan->header('Authorization')[0]);
        $this->assertSame('Ayam Uji', $permintaan['fields']['nama']['stringValue']);
        $this->assertSame('25000', $permintaan['fields']['harga']['integerValue']);
        $this->assertTrue($permintaan['fields']['tersedia']['booleanValue']);
        $this->assertSame($menu->kategori->nama, $permintaan['fields']['kategori_nama']['stringValue']);
    }

    public function test_token_dipakai_ulang_untuk_beberapa_dokumen(): void
    {
        $this->nyalakanCermin();

        Menu::factory()->count(2)->create();

        $this->assertCount(1, Http::recorded(fn (Request $r) => str_contains($r->url(), 'oauth2.googleapis.com')));
    }

    public function test_menu_dihapus_hilang_dari_firestore_dan_dipulihkan_disalin_lagi(): void
    {
        $this->nyalakanCermin();
        $menu = Menu::factory()->create();

        $menu->delete();
        $this->assertCount(1, $this->permintaanFirestore('DELETE', 'menu'));

        $menu->restore();
        $this->assertCount(2, $this->permintaanFirestore('PATCH', 'menu'));
    }

    public function test_hanya_pengumuman_terbit_yang_disalin(): void
    {
        $this->nyalakanCermin();

        Pengumuman::factory()->create();
        $this->assertCount(1, $this->permintaanFirestore('PATCH', 'pengumuman'));

        Pengumuman::factory()->draf()->create();
        $this->assertCount(1, $this->permintaanFirestore('PATCH', 'pengumuman'));
        $this->assertCount(1, $this->permintaanFirestore('DELETE', 'pengumuman'));
    }

    public function test_galat_firebase_tidak_menggagalkan_penyimpanan(): void
    {
        $this->nyalakanCermin(403, ['error' => ['message' => 'Izin ditolak']]);

        $kategori = Kategori::factory()->create();

        $this->assertDatabaseHas('kategori', ['id' => $kategori->id]);
    }

    public function test_perintah_sinkron_menyalin_semua_data_layak_tampil(): void
    {
        Menu::factory()->count(2)->create();
        Pengumuman::factory()->create();
        Pengumuman::factory()->draf()->create();
        Menu::factory()->create()->delete();
        $this->nyalakanCermin();

        $this->artisan('kriyuk:firebase-sinkron')
            ->expectsOutputToContain('2 menu, 1 pengumuman terbit')
            ->assertSuccessful();
    }

    public function test_perintah_sinkron_menolak_bila_cermin_belum_aktif(): void
    {
        $this->artisan('kriyuk:firebase-sinkron')->assertFailed();
    }

    public function test_sinkron_semua_melempar_galat_agar_terlihat(): void
    {
        Menu::factory()->create();
        $this->nyalakanCermin(500);

        $this->expectException(\RuntimeException::class);

        app(CerminFirebase::class)->sinkronSemua();
    }
}
