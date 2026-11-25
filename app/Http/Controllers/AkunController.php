<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiKataSandiRequest;
use App\Http\Requests\UbahProfilRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AkunController extends Controller
{
    public function show(Request $request): View
    {
        return view('akun.show', ['user' => $request->user()]);
    }

    public function perbaruiProfil(UbahProfilRequest $request): RedirectResponse
    {
        // validated() hanya berisi name dan no_hp, jadi role, status_akun, dan email tidak bisa ikut berubah.
        $request->user()->update($request->validated());

        return redirect()->route('akun')->with('success', 'Profil diperbarui.');
    }

    public function gantiKataSandi(GantiKataSandiRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Cast "hashed" di model meng-hash kata sandi baru. Token "ingat saya" lama ikut diganti, sehingga
        // perangkat lain yang masih menyimpan cookie tersebut tidak otomatis masuk lagi.
        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('akun')->with('success', 'Kata sandi diganti.');
    }
}
