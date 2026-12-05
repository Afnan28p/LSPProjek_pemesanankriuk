<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\TolakAkunRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\VerifikasiAkun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Admin memverifikasi pendaftaran akun pelanggan lewat API. */
class AkunController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['sometimes', 'in:menunggu,diterima,ditolak,semua'],
            'q' => ['sometimes', 'string', 'max:100'],
        ]);

        $status = $request->query('status', 'menunggu');
        $query = User::query()->pelanggan();

        if ($status !== 'semua') {
            $query->where('status_akun', $status);
        }

        if ($request->filled('q')) {
            $pola = '%'.addcslashes($request->query('q'), '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $pola)->orWhere('email', 'like', $pola));
        }

        // Antrean verifikasi: yang paling lama menunggu di atas.
        $status === 'menunggu' ? $query->orderBy('created_at')->orderBy('id') : $query->latest()->orderByDesc('id');

        return UserResource::collection($query->paginate(self::PER_HALAMAN)->withQueryString());
    }

    public function terima(Request $request, User $user, VerifikasiAkun $verifikasi): JsonResponse
    {
        return $this->verifikasi($request, $user, $verifikasi, StatusAkun::Diterima, null);
    }

    public function tolak(TolakAkunRequest $request, User $user, VerifikasiAkun $verifikasi): JsonResponse
    {
        return $this->verifikasi($request, $user, $verifikasi, StatusAkun::Ditolak, $request->validated('alasan'));
    }

    private function verifikasi(Request $request, User $user, VerifikasiAkun $verifikasi, StatusAkun $hasil, ?string $catatan): JsonResponse
    {
        abort_if($user->role === Role::Admin, 403, 'Akun admin tidak bisa diverifikasi.');

        $akun = $verifikasi->jalankan($user, $request->user(), $hasil, $catatan);

        abort_if($akun === null, 409, 'Akun ini sudah diverifikasi oleh admin lain.');

        return (new UserResource($akun))
            ->additional(['message' => $hasil === StatusAkun::Diterima ? "Akun {$akun->name} diterima." : "Akun {$akun->name} ditolak."])
            ->response();
    }
}
