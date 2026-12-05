<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GantiKataSandiRequest;
use App\Http\Requests\UbahProfilRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/** Pelanggan mengubah profil (nama, nomor HP) dan kata sandi. Aturannya sama dengan halaman Akun di web. */
class AkunController extends Controller
{
    public function perbaruiProfil(UbahProfilRequest $request): JsonResponse
    {
        // validated() hanya berisi name dan no_hp, jadi role, status_akun, dan email tidak bisa ikut berubah.
        $request->user()->update($request->validated());

        return (new UserResource($request->user()))->additional(['message' => 'Profil diperbarui.'])->response();
    }

    public function gantiKataSandi(GantiKataSandiRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        // Token lain (perangkat lain) dicabut: siapa pun yang mungkin memegang token lama harus masuk ulang.
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->json(['message' => 'Kata sandi diganti. Token di perangkat lain sudah dicabut.']);
    }
}
