<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekStatusPendaftaranRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class StatusPendaftaranController extends Controller
{
    public function show(): View
    {
        return view('auth.status-pendaftaran');
    }

    public function cek(CekStatusPendaftaranRequest $request): RedirectResponse
    {
        $input = $request->safe()->only(['email', 'no_hp']);

        $user = User::cariPendaftaran($input['email'], $input['no_hp']);

        // Pesan yang sama untuk "email tidak ada" dan "nomor HP tidak cocok", agar tidak membocorkan
        // apakah sebuah email terdaftar.
        if (! $user) {
            return redirect()
                ->route('status-pendaftaran')
                ->withInput($input)
                ->withErrors(['data' => 'Data tidak ditemukan. Periksa lagi email dan nomor HP yang kamu pakai saat mendaftar.']);
        }

        return redirect()
            ->route('status-pendaftaran')
            ->withInput($input)
            ->with('hasil', [
                'nama' => $user->name,
                'status' => $user->status_akun->value,
                'didaftar' => $this->waktu($user->created_at),
                'diverifikasi' => $user->diverifikasi_pada ? $this->waktu($user->diverifikasi_pada) : null,
                'catatan' => $user->catatan_verifikasi,
            ]);
    }

    private function waktu($waktu): string
    {
        return $waktu->translatedFormat('l, d F Y, H.i').' WIB';
    }
}
