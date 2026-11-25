<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute berdasarkan role. Alias "role" (didaftarkan di bootstrap/app.php).
 *
 *   Route::middleware('role:admin')       hanya admin
 *   Route::middleware('role:pelanggan')   hanya pelanggan
 *   Route::middleware('role:admin,pelanggan')   salah satunya
 *
 * Harus dipasang SETELAH middleware "auth". Role yang salah menghasilkan 403 dengan pesan, bukan redirect:
 * pengguna sudah login, jadi yang dijelaskan adalah "kamu tidak berhak", bukan "silakan masuk".
 */
class PastikanRole
{
    public function handle(Request $request, Closure $next, string ...$role): Response
    {
        // Salah ketik di definisi rute (misalnya role:admn) harus ketahuan saat pengembangan,
        // bukan diam-diam menolak semua orang atau, lebih buruk, meloloskan semua orang.
        $diizinkan = array_map(
            fn (string $nama) => Role::tryFrom($nama) ?? throw new InvalidArgumentException("Role tidak dikenal pada middleware role: {$nama}"),
            $role,
        );

        $user = $request->user();

        if (! $user || ! in_array($user->role, $diizinkan, true)) {
            abort(403, $this->pesan($diizinkan));
        }

        return $next($request);
    }

    /** @param  array<int, Role>  $diizinkan */
    private function pesan(array $diizinkan): string
    {
        if (count($diizinkan) === 1) {
            return 'Halaman ini hanya untuk '.mb_strtolower($diizinkan[0]->label()).'.';
        }

        return 'Kamu tidak punya akses ke halaman ini.';
    }
}
