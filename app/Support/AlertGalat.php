<?php

namespace App\Support;

use App\Mail\LaporanGalat;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Alert notification: setiap exception serius yang di-report ditulis juga ke channel log "alert" (satu baris per
 * kejadian), dihitung untuk banner admin, dan diemailkan ke admin dengan pembatasan.
 *
 * Penyimpanan hitungan sengaja paling sederhana: banner membaca langsung file storage/logs/alert-*.log dan menghitung
 * baris ERROR dalam 24 jam terakhir. Tidak ada tabel atau counter di cache karena database (dan cache bila memakai
 * database) bisa jadi justru sumber masalahnya: pencatatan dan banner tetap bekerja saat database mati.
 * Throttle email juga berbasis file (waktu ubah satu berkas kecil) dengan alasan yang sama.
 *
 * Semua pekerjaan di sini dibungkus try/catch: alert yang gagal tidak boleh membuat galat baru yang menutupi galat asli.
 */
class AlertGalat
{
    private ?int $jumlahMemo = null;

    /** Dipanggil dari bootstrap/app.php untuk setiap exception yang di-report. */
    public function laporkan(Throwable $e): void
    {
        if ($this->diabaikan($e)) {
            return;
        }

        try {
            $pesan = Str::limit(trim(Str::before($e->getMessage(), "\n")) ?: class_basename($e), 200);
            $konteks = $this->konteks($e);

            // Hanya teks dan angka (tanpa objek exception) agar tiap kejadian tepat satu baris tanpa stack trace.
            Log::channel('alert')->error($pesan, $konteks);

            $this->jumlahMemo = null;
            $this->kirimEmail($pesan, $konteks);
        } catch (Throwable) {
            // Sengaja diam.
        }
    }

    /** Banyak error dalam jendela waktu terakhir (24 jam), dihitung dari berkas log alert. */
    public function jumlahDalamJendela(): int
    {
        if ($this->jumlahMemo !== null) {
            return $this->jumlahMemo;
        }

        $jumlah = 0;

        try {
            $batas = CarbonImmutable::now()->subHours((int) config('alert.jendela_jam'));

            foreach ($this->berkasLog() as $berkas) {
                // Berkas yang terakhir diubah sebelum jendela dimulai pasti tidak punya baris yang relevan.
                if (filemtime($berkas) < $batas->getTimestamp()) {
                    continue;
                }

                foreach (new \SplFileObject($berkas) as $baris) {
                    if (is_string($baris) && preg_match('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\] \S+\.ERROR: /', $baris, $cocok)
                        && CarbonImmutable::parse($cocok[1])->greaterThanOrEqualTo($batas)) {
                        $jumlah++;
                    }
                }
            }
        } catch (Throwable) {
            $jumlah = 0;
        }

        return $this->jumlahMemo = $jumlah;
    }

    /** @return array<int, string> berkas alert-YYYY-MM-DD.log yang ada */
    private function berkasLog(): array
    {
        $dasar = config('logging.channels.alert.path');
        $pola = dirname($dasar).'/'.pathinfo($dasar, PATHINFO_FILENAME).'-*.log';

        return glob($pola) ?: [];
    }

    private function diabaikan(Throwable $e): bool
    {
        // Kesalahan pengguna, bukan masalah aplikasi: validasi, login, hak akses, data tidak ada, sesi habis, unggahan besar.
        if ($e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof AuthorizationException
            || $e instanceof ModelNotFoundException || $e instanceof TokenMismatchException || $e instanceof PostTooLargeException) {
            return true;
        }

        // Galat HTTP di bawah 500 (404, 403, 419, 429, ...) bukan error aplikasi.
        return $e instanceof HttpExceptionInterface && $e->getStatusCode() < 500;
    }

    /** @return array<string, mixed> */
    private function konteks(Throwable $e): array
    {
        $permintaan = app()->bound('request') ? app('request') : null;

        try {
            // Hanya membaca id dari session bila bisa; bila database mati, id pengguna dikosongkan.
            $idPengguna = $permintaan?->hasSession() ? auth()->id() : null;
        } catch (Throwable) {
            $idPengguna = null;
        }

        return [
            'url' => $permintaan && (! app()->runningInConsole() || app()->runningUnitTests()) ? Str::limit($permintaan->fullUrl(), 300) : 'konsol',
            'metode' => $permintaan?->method() ?? '-',
            'user_id' => $idPengguna,
            'kelas' => get_class($e),
            'lokasi' => str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()).':'.$e->getLine(),
            'waktu' => now()->toDateTimeString(),
        ];
    }

    /** Email ke admin, paling banyak satu per jeda (10 menit), lewat mailer yang dikonfigurasi (bawaan: log). */
    private function kirimEmail(string $pesan, array $konteks): void
    {
        if (! $this->bolehKirim()) {
            return;
        }

        Mail::mailer(config('alert.mailer'))
            ->to($this->penerima())
            ->send(new LaporanGalat($pesan, $konteks, $this->jumlahDalamJendela()));
    }

    /**
     * Throttle berbasis berkas: kirim bila berkas penanda belum ada atau sudah lebih tua dari jeda, lalu perbarui
     * waktunya. flock mencegah dua permintaan bersamaan sama-sama lolos.
     */
    private function bolehKirim(): bool
    {
        $berkas = storage_path('framework/alert-email-terakhir');
        $dir = dirname($berkas);

        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $pegangan = fopen($berkas, 'c+');

        if ($pegangan === false || ! flock($pegangan, LOCK_EX)) {
            return false;
        }

        try {
            clearstatcache(true, $berkas);
            $terakhir = (int) filemtime($berkas);
            $baruDibuat = filesize($berkas) === 0;
            $jeda = (int) config('alert.jeda_email_menit') * 60;

            if (! $baruDibuat && time() - $terakhir < $jeda) {
                return false;
            }

            ftruncate($pegangan, 0);
            fwrite($pegangan, (string) time());
            fflush($pegangan);
            touch($berkas);

            return true;
        } finally {
            flock($pegangan, LOCK_UN);
            fclose($pegangan);
        }
    }

    /** @return array<int, string> */
    private function penerima(): array
    {
        try {
            $email = User::query()->where('role', 'admin')->where('status_akun', 'diterima')->pluck('email')->all();
        } catch (Throwable) {
            $email = [];
        }

        return $email !== [] ? $email : [config('alert.penerima_cadangan')];
    }
}
