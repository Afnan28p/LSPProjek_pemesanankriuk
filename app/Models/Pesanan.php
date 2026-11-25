<?php

namespace App\Models;

use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use Database\Factories\PesananFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Pesanan extends Model
{
    /** @use HasFactory<PesananFactory> */
    use HasFactory;

    private const MAKS_PERCOBAAN_KODE = 5;

    protected $table = 'pesanan';

    protected $fillable = [
        'kode', 'user_id', 'tipe_layanan', 'catatan', 'total', 'status',
        'alasan_penolakan', 'diverifikasi_oleh', 'diverifikasi_pada',
    ];

    /** true bila kode dibuat otomatis oleh model ini (bukan diisi pemanggil). Hanya kode otomatis yang boleh dibuat ulang. */
    private bool $kodeOtomatis = false;

    protected static function booted(): void
    {
        static::creating(function (Pesanan $pesanan) {
            if (blank($pesanan->kode)) {
                $pesanan->kode = static::nomorBerikutnya();
                $pesanan->kodeOtomatis = true;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StatusPesanan::class,
            'tipe_layanan' => TipeLayanan::class,
            'total' => 'integer',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Admin yang menerima atau menolak pesanan. */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /** Pembayaran terakhir (satu pesanan bisa punya beberapa karena upload ulang setelah ditolak). */
    public function pembayaranTerbaru(): HasOne
    {
        return $this->hasOne(Pembayaran::class)->latestOfMany();
    }

    /** Pelanggan boleh mengunggah bukti hanya saat status masih menunggu pembayaran (aturan ada di StatusPesanan). */
    public function bisaDibayar(): bool
    {
        return $this->status->bisaBerubahKe(StatusPesanan::MenungguKonfirmasiPembayaran);
    }

    /**
     * Penanda "versi" tampilan status: berubah bila status pesanan atau pembayaran terbarunya berubah. Dipakai polling
     * untuk tahu kapan halaman perlu diperbarui. Relasi pembayaranTerbaru harus sudah dimuat.
     */
    public function versiTampilan(): string
    {
        $bayar = $this->pembayaranTerbaru;

        return implode('|', [$this->status->value, $bayar?->id, $bayar?->status->value]);
    }

    /**
     * Pelanggan membatalkan pesanan. Status dibaca ulang dengan kunci baris di dalam transaksi, jadi bila admin baru
     * saja mengubah status (pesanan sudah ditolak, atau pembayaran sudah dikirim), pembatalan ditolak walau halaman
     * di browser pelanggan masih menampilkan tombol Batalkan.
     *
     * @return bool true bila berhasil dibatalkan, false bila statusnya sudah tidak mengizinkan
     */
    public function batalkan(): bool
    {
        return DB::transaction(function () {
            $terkini = static::query()->lockForUpdate()->findOrFail($this->id);

            $bisa = $terkini->status->bisaDibatalkan();

            if ($bisa) {
                $terkini->update(['status' => StatusPesanan::Dibatalkan]);
            }

            // Objek ini ikut disegarkan supaya pemanggil melihat status sebenarnya.
            $this->setRawAttributes($terkini->getAttributes(), true);

            return $bisa;
        });
    }

    /** Pesanan::status(StatusPesanan::Diproses, StatusPesanan::Selesai) */
    public function scopeStatus(Builder $query, StatusPesanan ...$status): void
    {
        $query->whereIn('status', array_map(fn (StatusPesanan $s) => $s->value, $status));
    }

    /**
     * Kode berikutnya untuk hari ini: KRK-YYMMDD-XXXX, XXXX urut per hari dimulai dari 0001.
     * Contoh: KRK-261125-0001, KRK-261125-0002, lalu besoknya KRK-261126-0001.
     *
     * Cara menjamin tidak bentrok (dua lapis):
     * 1. Nomor dihitung dari kode terakhir hari itu + 1 (lebar tetap 4 digit, jadi urutan teks = urutan angka).
     * 2. Kolom kode punya unique index. Jika dua pesanan dibuat bersamaan dan mendapat nomor yang sama,
     *    insert kedua ditolak database, lalu performInsert() menghitung ulang dan mencoba lagi.
     *    Jadi kode ganda tidak pernah tersimpan, dan tidak perlu mengunci tabel.
     */
    public static function nomorBerikutnya(): string
    {
        $awalan = 'KRK-'.now()->format('ymd').'-';

        $terakhir = static::query()
            ->where('kode', 'like', $awalan.'%')
            ->orderByDesc('kode')
            ->value('kode');

        $urutan = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        if ($urutan > 9999) {
            throw new RuntimeException('Nomor pesanan hari ini sudah melewati 9999.');
        }

        return $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    protected function performInsert(Builder $query)
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return parent::performInsert($query);
            } catch (UniqueConstraintViolationException $e) {
                if (! $this->kodeOtomatis || $percobaan >= self::MAKS_PERCOBAAN_KODE) {
                    throw $e;
                }

                $this->kode = static::nomorBerikutnya();
            }
        }
    }
}
