<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\BuatPesananApiRequest;
use App\Http\Resources\PesananResource;
use App\Models\Pesanan;
use App\Support\BuatPesanan;
use App\Support\CheckoutException;
use App\Support\Keranjang;
use App\Support\KeranjangException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** "Pesanan saya" lewat API: daftar, buat, detail, status (untuk polling), dan batal. Hanya pesanan milik sendiri. */
class PesananController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['sometimes', 'in:aktif,selesai,ditolak']]);

        $query = Pesanan::query()
            ->where('user_id', $request->user()->id)
            ->withSum('detail as jumlah_item', 'jumlah')
            ->with('pembayaranTerbaru');

        if ($request->filled('status')) {
            $query->whereIn('status', StatusPesanan::nilaiKelompok($request->query('status')));
        }

        return PesananResource::collection($query->latest()->orderByDesc('id')->paginate(self::PER_HALAMAN)->withQueryString());
    }

    /**
     * Membuat pesanan dari daftar item. Dipakai alur yang sama dengan checkout web: item dimasukkan ke Keranjang
     * sementara (hidup hanya selama permintaan ini), lalu BuatPesanan membaca ulang harga dan ketersediaan menu
     * dari database di dalam transaksi.
     */
    public function store(BuatPesananApiRequest $request, BuatPesanan $buat): JsonResponse
    {
        $user = $request->user();

        // Header Idempotency-Key (opsional): permintaan ulang dengan kunci yang sama (misalnya karena koneksi putus
        // sebelum jawaban diterima) mengembalikan pesanan yang sama, bukan membuat pesanan kedua.
        $kunci = $request->header('Idempotency-Key');
        $cacheKey = $kunci ? 'api-pesanan:'.$user->id.':'.hash('sha256', $kunci) : null;

        if ($cacheKey && ($id = Cache::get($cacheKey))) {
            return (new PesananResource(Pesanan::query()->with(['detail', 'pembayaranTerbaru'])->findOrFail($id)))
                ->additional(['message' => 'Pesanan ini sudah dibuat sebelumnya dengan Idempotency-Key yang sama.'])
                ->response();
        }

        // Dua permintaan dengan kunci sama yang tiba bersamaan: hanya yang pertama boleh lanjut (Cache::add atomik).
        abort_if($cacheKey && ! Cache::add($cacheKey.':proses', true, now()->addSeconds(30)), 409, 'Permintaan dengan Idempotency-Key ini sedang diproses.');

        $keranjang = new Keranjang(new Store('api-pesanan', new ArraySessionHandler(1)));

        foreach ($request->validated('item') as $i => $baris) {
            try {
                $keranjang->tambah((int) $baris['menu_id'], (int) $baris['jumlah']);
            } catch (KeranjangException $e) {
                $this->lepas($cacheKey);

                throw ValidationException::withMessages(["item.$i.menu_id" => $e->getMessage()]);
            }
        }

        try {
            $pesanan = $buat->jalankan($user, $keranjang, TipeLayanan::from($request->validated('tipe_layanan')), $request->validated('catatan'));
        } catch (CheckoutException $e) {
            $this->lepas($cacheKey);

            throw ValidationException::withMessages(['item' => $e->getMessage()]);
        }

        if ($cacheKey) {
            Cache::put($cacheKey, $pesanan->id, now()->addDay());
            $this->lepas($cacheKey);
        }

        return (new PesananResource($pesanan->load(['detail', 'pembayaranTerbaru'])))
            ->additional(['message' => "Pesanan {$pesanan->kode} terkirim. Tunggu konfirmasi admin."])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Pesanan $pesanan): PesananResource
    {
        Gate::authorize('view', $pesanan);

        return new PesananResource($pesanan->load(['detail', 'pembayaranTerbaru']));
    }

    /** Jawaban ringan untuk polling dari aplikasi klien (cukup status, tanpa detail menu). */
    public function status(Pesanan $pesanan): JsonResponse
    {
        Gate::authorize('view', $pesanan);

        $pesanan->load('pembayaranTerbaru');

        return response()->json(['data' => [
            'kode' => $pesanan->kode,
            'status' => $pesanan->status->value,
            'label' => $pesanan->status->label(),
            'final' => $pesanan->status->isFinal(),
            'pembayaran' => $pesanan->pembayaranTerbaru?->status->value,
            'diperbarui_pada' => $pesanan->updated_at?->toIso8601String(),
        ]])->header('Cache-Control', 'no-store');
    }

    public function batal(Pesanan $pesanan): JsonResponse
    {
        // Policy menjawab "siapa" (pemilik); batalkan() menjawab "kapan" (status masih mengizinkan, dicek dengan kunci baris).
        Gate::authorize('batal', $pesanan);

        abort_unless($pesanan->batalkan(), 409, 'Pesanan ini sudah tidak bisa dibatalkan ('.$pesanan->status->label().').');

        return (new PesananResource($pesanan->load(['detail', 'pembayaranTerbaru'])))
            ->additional(['message' => "Pesanan {$pesanan->kode} dibatalkan."])
            ->response();
    }

    private function lepas(?string $cacheKey): void
    {
        if ($cacheKey) {
            Cache::forget($cacheKey.':proses');
        }
    }
}
