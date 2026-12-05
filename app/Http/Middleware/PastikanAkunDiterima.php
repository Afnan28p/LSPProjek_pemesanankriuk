<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "akun.diterima". Memaksa keluar pengguna yang sedang login tetapi statusnya bukan "diterima".
 *
 * Form login sudah menolak akun semacam itu, tetapi status bisa berubah SETELAH seseorang login
 * (misalnya admin menolak akunnya saat sesinya masih aktif, atau sesi "ingat saya" yang lama).
 * Middleware ini menutup celah itu: pada permintaan berikutnya sesinya diakhiri.
 */
class PastikanAkunDiterima
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $pesan = $user?->status_akun->pesanTidakBisaMasuk();

        if ($pesan === null) {
            return $next($request);
        }

        // API (token Bearer, tanpa sesi): tidak ada sesi untuk diakhiri, jadi token yang sedang dipakai dicabut.
        if (! $request->hasSession()) {
            $token = $user->currentAccessToken();

            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            abort(403, $pesan);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['akun' => $pesan])
            ->with('status_akun', $user->status_akun->value);
    }
}
