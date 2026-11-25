<?php

namespace App\Support;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyimpan, mengubah, dan menghapus pengumuman beserta file gambar dan videonya di disk "public".
 *
 * Aturan agar tidak ada file yatim atau data yang kehilangan filenya:
 * - File baru disimpan lebih dulu; bila penyimpanan ke database gagal, file baru itu dihapus lagi.
 * - File lama baru dihapus SETELAH database berhasil diperbarui (commit). Jika urutannya terbalik dan database gagal,
 *   pengumuman akan menunjuk ke file yang sudah hilang.
 * - Menghapus pengumuman menghapus gambar dan videonya juga.
 */
class SimpanPengumuman
{
    public const FOLDER = 'pengumuman';

    /**
     * @param  array{judul: string, ringkasan: string, isi: string, video_url?: ?string, terbit: bool}  $data
     */
    public function buat(User $penulis, array $data, ?UploadedFile $gambar, ?UploadedFile $video): Pengumuman
    {
        $baru = [];

        try {
            return DB::transaction(function () use ($penulis, $data, $gambar, $video, &$baru) {
                return Pengumuman::create([
                    'judul' => $data['judul'],
                    'ringkasan' => $data['ringkasan'],
                    'isi' => $data['isi'],
                    'gambar' => $gambar ? $baru[] = $gambar->store(self::FOLDER, 'public') : null,
                    'video' => $video ? $baru[] = $video->store(self::FOLDER, 'public') : null,
                    'video_url' => $video ? null : ($data['video_url'] ?? null),
                    'diterbitkan_pada' => $data['terbit'] ? now() : null,
                    'user_id' => $penulis->getKey(),
                ]);
            });
        } catch (Throwable $e) {
            $this->hapusFile($baru);

            throw $e;
        }
    }

    /**
     * @param  array{judul: string, ringkasan: string, isi: string, video_url?: ?string, terbit: bool}  $data
     */
    public function ubah(Pengumuman $pengumuman, array $data, ?UploadedFile $gambar, ?UploadedFile $video, bool $hapusGambar, bool $hapusVideo): Pengumuman
    {
        $baru = [];
        $lama = [];

        try {
            DB::transaction(function () use ($pengumuman, $data, $gambar, $video, $hapusGambar, $hapusVideo, &$baru, &$lama) {
                $atribut = [
                    'judul' => $data['judul'],
                    'ringkasan' => $data['ringkasan'],
                    'isi' => $data['isi'],
                    // Yang sudah terbit tetap memakai tanggal terbit aslinya; draf yang diterbitkan memakai waktu sekarang.
                    'diterbitkan_pada' => $data['terbit'] ? ($pengumuman->diterbitkan_pada ?? now()) : null,
                ];

                if ($gambar || $hapusGambar) {
                    $lama[] = $pengumuman->gambar;
                    $atribut['gambar'] = $gambar ? $baru[] = $gambar->store(self::FOLDER, 'public') : null;
                }

                // Video: file baru menggantikan semuanya; tautan YouTube baru menggantikan file lama; "hapus" mengosongkan keduanya.
                $urlBaru = $data['video_url'] ?? null;

                if ($video) {
                    $lama[] = $pengumuman->video;
                    $atribut['video'] = $baru[] = $video->store(self::FOLDER, 'public');
                    $atribut['video_url'] = null;
                } elseif ($hapusVideo) {
                    $lama[] = $pengumuman->video;
                    $atribut['video'] = null;
                    $atribut['video_url'] = null;
                } elseif ($urlBaru !== null) {
                    $lama[] = $pengumuman->video;
                    $atribut['video'] = null;
                    $atribut['video_url'] = $urlBaru;
                } else {
                    // Kolom tautan dikosongkan di form dan video file tidak diganti: tautan lama dihapus, file tetap.
                    $atribut['video_url'] = null;
                }

                $pengumuman->update($atribut);
            });
        } catch (Throwable $e) {
            $this->hapusFile($baru);

            throw $e;
        }

        // Database sudah tersimpan: aman menghapus file lama.
        $this->hapusFile($lama);

        return $pengumuman;
    }

    public function hapus(Pengumuman $pengumuman): void
    {
        $file = [$pengumuman->gambar, $pengumuman->video];

        $pengumuman->delete();

        $this->hapusFile($file);
    }

    /** @param array<int, ?string> $path */
    private function hapusFile(array $path): void
    {
        foreach (array_filter($path) as $p) {
            Storage::disk('public')->delete($p);
        }
    }
}
