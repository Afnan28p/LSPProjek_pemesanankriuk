<?php

namespace Tests\Feature\Otorisasi;

use App\Models\Pesanan;
use App\Models\User;
use App\Policies\PesananPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PesananPolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;

    private User $orangLain;

    private User $admin;

    private Pesanan $pesanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::factory()->create(['name' => 'Pemilik']);
        $this->orangLain = User::factory()->create(['name' => 'Orang Lain']);
        $this->admin = User::factory()->admin()->create();
        $this->pesanan = Pesanan::factory()->for($this->pemilik, 'user')->create();
    }

    public function test_policy_ditemukan_otomatis_untuk_model_pesanan(): void
    {
        $this->assertInstanceOf(PesananPolicy::class, Gate::getPolicyFor(Pesanan::class));
    }

    public function test_pemilik_boleh_melihat_membayar_dan_membatalkan(): void
    {
        $this->assertTrue($this->pemilik->can('view', $this->pesanan));
        $this->assertTrue($this->pemilik->can('bayar', $this->pesanan));
        $this->assertTrue($this->pemilik->can('batal', $this->pesanan));
    }

    public function test_bukan_pemilik_tidak_boleh_melakukan_apa_pun(): void
    {
        $this->assertFalse($this->orangLain->can('view', $this->pesanan));
        $this->assertFalse($this->orangLain->can('bayar', $this->pesanan));
        $this->assertFalse($this->orangLain->can('batal', $this->pesanan));
    }

    public function test_admin_boleh_melihat_semua_pesanan(): void
    {
        $this->assertTrue($this->admin->can('view', $this->pesanan));
    }

    public function test_admin_tidak_boleh_membayar_atau_membatalkan_atas_nama_pelanggan(): void
    {
        $this->assertFalse($this->admin->can('bayar', $this->pesanan));
        $this->assertFalse($this->admin->can('batal', $this->pesanan));
    }

    public function test_tamu_ditolak_untuk_semua_aksi(): void
    {
        foreach (['view', 'bayar', 'batal'] as $aksi) {
            $this->assertFalse(Gate::forUser(null)->allows($aksi, $this->pesanan), "tamu tidak boleh {$aksi}");
        }
    }

    public function test_pemilik_diperiksa_lewat_user_id_bukan_lewat_nama_atau_email(): void
    {
        // Dua user bernama sama: yang boleh hanya yang user_id-nya cocok.
        $kembar = User::factory()->create(['name' => 'Pemilik']);

        $this->assertFalse($kembar->can('view', $this->pesanan));
    }

    public function test_authorize_melempar_403_untuk_bukan_pemilik(): void
    {
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        Gate::forUser($this->orangLain)->authorize('view', $this->pesanan);
    }
}
