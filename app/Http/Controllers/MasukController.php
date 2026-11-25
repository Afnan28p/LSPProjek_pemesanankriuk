<?php

namespace App\Http\Controllers;

use App\Enums\StatusAkun;
use App\Http\Requests\MasukRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MasukController extends Controller
{
    public function create(): View
    {
        return view('auth.masuk');
    }

    public function store(MasukRequest $request): RedirectResponse
    {
        $user = $request->kredensialValid();

        // Kredensial benar tetapi akun belum diterima admin: sesi login tidak dibuat sama sekali.
        // (Auth::login belum dipanggil, jadi tidak ada sesi atau cookie "ingat saya" yang perlu dibatalkan.)
        if (! $user->akunDiterima()) {
            return redirect()->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['akun' => $this->pesanAkun($user->status_akun)])
                ->with('status_akun', $user->status_akun->value);
        }

        Auth::login($user, $request->boolean('ingat'));

        // Ganti ID sesi setelah login agar sesi lama yang mungkin sudah diketahui orang lain tidak berlaku (session fixation).
        $request->session()->regenerate();

        // Admin selalu ke dashboard; pelanggan kembali ke halaman yang tadi dituju (intended), atau ke daftar menu.
        if ($user->isAdmin()) {
            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('menu'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // Sesi dihapus total dan token CSRF diganti, sehingga form lama tidak bisa dipakai ulang.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('success', 'Kamu sudah keluar.');
    }

    private function pesanAkun(StatusAkun $status): string
    {
        return match ($status) {
            StatusAkun::Menunggu => 'Akunmu masih menunggu verifikasi admin, jadi belum bisa dipakai untuk masuk.',
            StatusAkun::Ditolak => 'Pendaftaran akunmu ditolak, jadi akun ini tidak bisa dipakai untuk masuk.',
            StatusAkun::Diterima => '',
        };
    }
}
