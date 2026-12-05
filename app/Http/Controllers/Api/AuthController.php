<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\CekStatusPendaftaranRequest;
use App\Http\Requests\DaftarRequest;
use App\Http\Requests\MasukRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Akun lewat API: daftar, cek status pendaftaran, masuk (mendapat token Bearer), profil, dan keluar.
 * Validasi dan aturan login sama dengan versi web (Form Request yang sama), hanya bentuk jawabannya JSON.
 */
class AuthController extends Controller
{
    public function daftar(DaftarRequest $request): JsonResponse
    {
        // role dan status_akun ditetapkan di sini, bukan dari input, supaya pendaftar tidak bisa menjadi admin.
        $user = new User($request->safe()->only(['name', 'email', 'no_hp', 'password']));
        $user->role = Role::Pelanggan;
        $user->status_akun = StatusAkun::Menunggu;
        $user->save();

        // Tidak ada token: akun baru harus diterima admin dulu.
        return (new UserResource($user))
            ->additional(['message' => 'Pendaftaran berhasil. Akunmu menunggu verifikasi admin. Cek statusnya di /api/auth/status-pendaftaran.'])
            ->response()
            ->setStatusCode(201);
    }

    public function statusPendaftaran(CekStatusPendaftaranRequest $request): JsonResponse
    {
        $input = $request->safe()->only(['email', 'no_hp']);
        $user = User::cariPendaftaran($input['email'], $input['no_hp']);

        // Pesan yang sama untuk "email tidak ada" dan "nomor HP tidak cocok", agar tidak membocorkan email terdaftar.
        // Dijawab langsung (bukan abort) karena handler galat mengganti pesan 404 dengan pesan umum.
        if ($user === null) {
            return response()->json(['message' => 'Data tidak ditemukan. Periksa lagi email dan nomor HP yang kamu pakai saat mendaftar.'], 404);
        }

        return response()->json(['data' => [
            'nama' => $user->name,
            'status_akun' => ['nilai' => $user->status_akun->value, 'label' => $user->status_akun->label()],
            'didaftar_pada' => $user->created_at?->toIso8601String(),
            'diverifikasi_pada' => $user->diverifikasi_pada?->toIso8601String(),
            'catatan' => $user->catatan_verifikasi,
        ]]);
    }

    public function masuk(MasukRequest $request): JsonResponse
    {
        // Pemeriksaan kata sandi dan batas 5 percobaan per menit (email + IP) sama dengan login web.
        $user = $request->kredensialValid();

        // Kredensial benar tetapi akun belum diterima: token tidak dibuat sama sekali.
        if (! $user->akunDiterima()) {
            return response()->json([
                'message' => $user->status_akun->pesanTidakBisaMasuk(),
                'status_akun' => $user->status_akun->value,
            ], 403);
        }

        // Nama perangkat hanya label di daftar token (misalnya "Postman"), bukan data penting.
        $perangkat = Str::limit(trim((string) $request->input('perangkat')) ?: 'api', 100, '');
        $token = $user->createToken($perangkat, ['*'], now()->addMinutes((int) config('sanctum.expiration')));

        return response()->json([
            'message' => 'Berhasil masuk.',
            'token' => $token->plainTextToken,
            'tipe_token' => 'Bearer',
            'kedaluwarsa_pada' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user),
        ]);
    }

    public function saya(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function keluar(Request $request): JsonResponse
    {
        // Hanya token yang dipakai saat ini yang dicabut; login di perangkat lain tetap berlaku.
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Kamu sudah keluar. Token ini tidak berlaku lagi.']);
    }
}
