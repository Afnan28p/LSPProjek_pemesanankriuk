<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Pemeriksaan kesehatan aplikasi untuk halaman /admin/kesehatan (unit "memantau resource"). Setiap pemeriksaan
 * mengembalikan satu bagian dengan status "ok", "peringatan", atau "gagal" beserta angka yang mendasarinya.
 *
 * Tiap pemeriksaan berdiri sendiri dan dibungkus try/catch: satu pemeriksaan yang gagal (misalnya database mati) hanya
 * menandai bagiannya "gagal", tidak membuat seluruh halaman error.
 */
class KesehatanSistem
{
    public const OK = 'ok';

    public const PERINGATAN = 'peringatan';

    public const GAGAL = 'gagal';

    private const URUTAN = [self::OK => 0, self::PERINGATAN => 1, self::GAGAL => 2];

    /** @param Closure(): (float|false)|null $diskBebas @param Closure(): (float|false)|null $diskTotal bisa diganti saat test */
    public function __construct(private readonly ?Closure $diskBebas = null, private readonly ?Closure $diskTotal = null) {}

    /** @return array{bagian: array<string, array<string, mixed>>, status: string, diperiksa: string} */
    public function periksa(): array
    {
        $bagian = [
            'database' => $this->aman(fn () => $this->database(), 'Database'),
            'disk' => $this->aman(fn () => $this->disk(), 'Ruang disk'),
            'storage' => $this->aman(fn () => $this->ukuranStorage(), 'Ukuran storage'),
            'memori' => $this->aman(fn () => $this->memori(), 'Memori PHP'),
            'lingkungan' => $this->aman(fn () => $this->lingkungan(), 'Lingkungan'),
            'respons' => $this->aman(fn () => $this->waktuRespons(), 'Waktu respons'),
        ];

        return [
            'bagian' => $bagian,
            'status' => $this->terburuk(array_column($bagian, 'status')),
            'diperiksa' => now()->format('H.i.s'),
            'log' => $this->barisLogAlert(),
        ];
    }

    // ---- database ------------------------------------------------------------------------------

    private function database(): array
    {
        $mulai = hrtime(true);

        try {
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            return ['judul' => 'Database', 'status' => self::GAGAL, 'ringkasan' => 'Tidak bisa terhubung ke database.', 'baris' => [['Koneksi', 'Gagal']]];
        }

        $ms = (hrtime(true) - $mulai) / 1e6;
        $nama = DB::getDatabaseName();
        $driver = DB::getDriverName();

        $ukuran = null;

        if ($driver === 'mysql') {
            // SUM(data_length + index_length): ukuran data dan indeks semua tabel dalam database ini (byte). Nama database lewat binding.
            $baris = DB::selectOne('SELECT COALESCE(SUM(data_length + index_length), 0) AS ukuran FROM information_schema.tables WHERE table_schema = ?', [$nama]);
            $ukuran = (int) $baris->ukuran;
        } elseif ($driver === 'sqlite' && $nama !== ':memory:' && is_file($nama)) {
            $ukuran = filesize($nama);
        }

        // COUNT(*) per tabel (tepat, bukan perkiraan information_schema). Nama tabel berasal dari skema, bukan dari input pengguna.
        $tabel = [];

        foreach (Schema::getTables() as $t) {
            $namaTabel = $t['name'];

            // Di MySQL, daftar tabel mencakup SEMUA database di server yang sama (mis. database proyek lain milik pengguna).
            // Hanya tabel database aplikasi ini yang dihitung; tanpa penyaringan COUNT(*) gagal karena tabel itu tidak ada di sini.
            if ($driver === 'mysql' && ($t['schema'] ?? $nama) !== $nama) {
                continue;
            }

            if (preg_match('/^[A-Za-z0-9_]+$/', $namaTabel) && ! str_starts_with($namaTabel, 'sqlite_')) {
                $tabel[$namaTabel] = DB::table($namaTabel)->count();
            }
        }

        ksort($tabel);

        $status = $ms > 1000 ? self::GAGAL : ($ms > 100 ? self::PERINGATAN : self::OK);

        return [
            'judul' => 'Database',
            'status' => $status,
            'ringkasan' => $status === self::OK ? 'Terhubung dan merespons cepat.' : 'Terhubung, tetapi respons lambat.',
            'baris' => [
                ['Koneksi', "Terhubung ({$driver})"],
                ['Waktu respons SELECT 1', number_format($ms, 1, ',', '.').' ms'],
                ['Nama database', $nama],
                ['Ukuran database', $ukuran === null ? 'tidak tersedia' : $this->format($ukuran)],
            ],
            'tabel' => $tabel,
        ];
    }

    // ---- disk dan storage ----------------------------------------------------------------------

    private function disk(): array
    {
        $bebas = (float) ($this->diskBebas ? ($this->diskBebas)() : @disk_free_space(base_path()));
        $total = (float) ($this->diskTotal ? ($this->diskTotal)() : @disk_total_space(base_path()));

        if ($total <= 0) {
            return ['judul' => 'Ruang disk', 'status' => self::GAGAL, 'ringkasan' => 'Ruang disk tidak terbaca.', 'baris' => []];
        }

        $persen = $bebas / $total * 100;
        $status = $persen < config('kesehatan.disk_gagal_persen') ? self::GAGAL : ($persen < config('kesehatan.disk_peringatan_persen') ? self::PERINGATAN : self::OK);

        return [
            'judul' => 'Ruang disk',
            'status' => $status,
            'ringkasan' => match ($status) {
                self::OK => 'Ruang disk cukup.',
                self::PERINGATAN => 'Ruang disk menipis (kurang dari '.config('kesehatan.disk_peringatan_persen').'%).',
                default => 'Ruang disk hampir habis.',
            },
            'baris' => [
                ['Tersisa', $this->format($bebas).' ('.number_format($persen, 1, ',', '.').'%)'],
                ['Terpakai', $this->format($total - $bebas)],
                ['Total', $this->format($total)],
            ],
            'persen_terpakai' => round(100 - $persen, 1),
        ];
    }

    private function ukuranStorage(): array
    {
        $app = $this->ukuranFolder(storage_path('app'));
        $log = $this->ukuranFolder(storage_path('logs'));

        // Log yang membengkak adalah tanda masalah (galat berulang) dan bisa menghabiskan disk.
        $status = $log > 100 * 1024 * 1024 ? self::PERINGATAN : self::OK;

        return [
            'judul' => 'Ukuran storage',
            'status' => $status,
            'ringkasan' => $status === self::OK ? 'Ukuran wajar.' : 'Folder log lebih dari 100 MB; periksa galat yang berulang.',
            'baris' => [['storage/app (gambar, video, bukti)', $this->format($app)], ['storage/logs', $this->format($log)]],
        ];
    }

    // ---- memori --------------------------------------------------------------------------------

    private function memori(): array
    {
        $batas = $this->bataMemori();
        $pakai = memory_get_usage(true);
        $puncak = memory_get_peak_usage(true);

        $status = $batas !== null && $puncak >= $batas * 0.8 ? self::PERINGATAN : self::OK;

        return [
            'judul' => 'Memori PHP',
            'status' => $status,
            'ringkasan' => $status === self::OK ? 'Pemakaian memori wajar.' : 'Puncak memori mendekati batas (80% atau lebih).',
            'baris' => [
                ['Dipakai sekarang', $this->format($pakai)],
                ['Puncak permintaan ini', $this->format($puncak)],
                ['memory_limit', $batas === null ? 'tanpa batas (-1)' : $this->format($batas)],
            ],
        ];
    }

    /** memory_limit dalam byte (null bila tanpa batas). Mengerti akhiran K, M, dan G. */
    public function bataMemori(?string $nilai = null): ?int
    {
        $nilai = trim($nilai ?? (string) ini_get('memory_limit'));

        if ($nilai === '' || $nilai === '-1') {
            return null;
        }

        $angka = (int) $nilai;

        return match (strtoupper(substr($nilai, -1))) {
            'G' => $angka * 1024 ** 3,
            'M' => $angka * 1024 ** 2,
            'K' => $angka * 1024,
            default => $angka,
        };
    }

    // ---- lingkungan ----------------------------------------------------------------------------

    private function lingkungan(): array
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        // file_exists (bukan is_dir): di Windows, PHP bisa menjawab false untuk is_dir() dan is_link() pada tautan storage yang
        // sebenarnya berfungsi (junction), sedangkan file_exists() benar (false bila tautan putus atau tidak ada).
        $linkStorage = file_exists(public_path('storage')) || is_link(public_path('storage'));
        $folder = ['storage/app' => storage_path('app'), 'storage/logs' => storage_path('logs'), 'storage/framework' => storage_path('framework'), 'bootstrap/cache' => base_path('bootstrap/cache')];
        $tidakBisaTulis = array_keys(array_filter($folder, fn ($p) => ! is_writable($p)));

        $status = self::OK;
        $catatan = [];

        if ($tidakBisaTulis !== []) {
            $status = self::GAGAL;
            $catatan[] = 'Folder tidak bisa ditulis: '.implode(', ', $tidakBisaTulis).'.';
        }

        if ($debug && $env === 'production') {
            $status = $this->terburuk([$status, self::PERINGATAN]);
            $catatan[] = 'APP_DEBUG menyala di production: detail galat dan konfigurasi bisa bocor ke pengunjung.';
        }

        if (! $linkStorage) {
            $status = $this->terburuk([$status, self::PERINGATAN]);
            $catatan[] = 'Tautan storage belum dibuat (jalankan php artisan storage:link); gambar dan video tidak akan tampil.';
        }

        return [
            'judul' => 'Lingkungan',
            'status' => $status,
            'ringkasan' => $catatan === [] ? 'Konfigurasi sesuai.' : implode(' ', $catatan),
            'baris' => [
                ['PHP', PHP_VERSION],
                ['Laravel', app()->version()],
                ['APP_ENV', $env],
                ['APP_DEBUG', $debug ? 'true' : 'false'],
                ['Driver session', (string) config('session.driver')],
                ['Driver cache', (string) config('cache.default')],
                ['storage:link', $linkStorage ? 'ada' : 'belum dibuat'],
                ['Storage bisa ditulis', $tidakBisaTulis === [] ? 'ya' : 'tidak ('.implode(', ', $tidakBisaTulis).')'],
            ],
        ];
    }

    // ---- waktu respons -------------------------------------------------------------------------

    private function waktuRespons(): array
    {
        $r = PencatatWaktu::ringkasan();

        if ($r['jumlah'] === 0) {
            return ['judul' => 'Waktu respons', 'status' => self::OK, 'ringkasan' => 'Belum ada permintaan yang tercatat.', 'baris' => [['Sampel', '0']], 'lambat' => []];
        }

        $status = $r['rata'] > config('kesehatan.ambang_rata_ms') ? self::PERINGATAN : self::OK;

        return [
            'judul' => 'Waktu respons',
            'status' => $status,
            'ringkasan' => $status === self::OK ? 'Rata-rata respons cepat.' : 'Rata-rata respons di atas '.config('kesehatan.ambang_rata_ms').' ms.',
            'baris' => [
                ['Rata-rata ('.$r['jumlah'].' permintaan terakhir)', number_format($r['rata'], 1, ',', '.').' ms'],
                ['Tertinggi', number_format($r['tertinggi'], 1, ',', '.').' ms'],
                ['Permintaan terlambat (> '.config('kesehatan.ambang_lambat_ms').' ms)', (string) count($r['lambat'])],
            ],
            'lambat' => $r['lambat'],
        ];
    }

    // ---- log alert -----------------------------------------------------------------------------

    /** @return array<int, string> N baris terakhir dari berkas alert-*.log (terbaru di bawah). */
    public function barisLogAlert(): array
    {
        try {
            $dasar = config('logging.channels.alert.path');
            $berkas = glob(dirname($dasar).'/'.pathinfo($dasar, PATHINFO_FILENAME).'-*.log') ?: [];
            sort($berkas);

            $baris = [];

            // Dari berkas terbaru mundur sampai cukup baris.
            foreach (array_reverse($berkas) as $b) {
                $isi = array_filter(file($b, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], fn ($l) => $l !== '');
                $baris = array_merge($isi, $baris);

                if (count($baris) >= config('kesehatan.baris_log')) {
                    break;
                }
            }

            return array_slice($baris, -(int) config('kesehatan.baris_log'));
        } catch (Throwable) {
            return [];
        }
    }

    // ---- bantu ---------------------------------------------------------------------------------

    /** Menjalankan satu pemeriksaan; bila melempar, bagiannya ditandai gagal tanpa menjatuhkan halaman. */
    private function aman(Closure $periksa, string $judul): array
    {
        try {
            return $periksa();
        } catch (Throwable $e) {
            return ['judul' => $judul, 'status' => self::GAGAL, 'ringkasan' => 'Pemeriksaan gagal dijalankan: '.class_basename($e).'.', 'baris' => []];
        }
    }

    /** @param array<int, string> $status */
    private function terburuk(array $status): string
    {
        return array_reduce($status, fn ($a, $b) => self::URUTAN[$b] > self::URUTAN[$a] ? $b : $a, self::OK);
    }

    private function ukuranFolder(string $folder): int
    {
        if (! is_dir($folder)) {
            return 0;
        }

        $total = 0;

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS)) as $berkas) {
            if ($berkas->isFile()) {
                $total += $berkas->getSize();
            }
        }

        return $total;
    }

    public function format(float|int $byte): string
    {
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $satuan) {
            if ($byte < 1024 || $satuan === 'TB') {
                return ($i === 0 ? number_format($byte, 0, ',', '.') : number_format($byte, 1, ',', '.')).' '.$satuan;
            }

            $byte /= 1024;
        }

        return (string) $byte;
    }
}
