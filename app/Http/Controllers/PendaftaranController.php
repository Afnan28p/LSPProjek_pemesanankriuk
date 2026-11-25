<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Requests\DaftarRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PendaftaranController extends Controller
{
    public function create(): View
    {
        return view('auth.daftar');
    }

    public function store(DaftarRequest $request): RedirectResponse
    {
        // Hanya field dari $fillable yang boleh diisi dari form. role dan status_akun ditetapkan di sini,
        // bukan dari input, supaya pendaftar tidak bisa mengirim role=admin atau status_akun=diterima.
        $user = new User($request->safe()->only(['name', 'email', 'no_hp', 'password']));
        $user->role = Role::Pelanggan;
        $user->status_akun = StatusAkun::Menunggu;
        $user->save();

        // Sengaja TIDAK login otomatis: akun baru harus diterima admin dulu.
        // Email dikirim lewat flash input (bukan query string) agar tidak tertinggal di riwayat browser atau log.
        return redirect()
            ->route('status-pendaftaran')
            ->withInput(['email' => $user->email])
            ->with('success', 'Pendaftaran berhasil. Akunmu sedang menunggu verifikasi admin, biasanya dalam hitungan jam. Cek statusnya di halaman ini kapan saja.');
    }
}
