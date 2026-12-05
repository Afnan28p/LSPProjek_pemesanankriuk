<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DaftarApiRequest;
use App\Http\Resources\PengumumanResource;
use App\Models\Pengumuman;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PengumumanController extends Controller
{
    public function index(DaftarApiRequest $request): AnonymousResourceCollection
    {
        // terbit(): draf dan yang dijadwalkan untuk nanti tidak pernah keluar lewat API.
        $query = Pengumuman::query()->terbit()->with('penulis:id,name');

        if ($request->filled('q')) {
            $query->where('judul', 'like', '%'.addcslashes($request->validated('q'), '%_\\').'%');
        }

        $query->latest('diterbitkan_pada')->orderByDesc('id');

        return PengumumanResource::collection($query->paginate($request->perHalaman(6))->withQueryString());
    }

    public function show(string $slug): PengumumanResource
    {
        return new PengumumanResource(
            Pengumuman::query()->terbit()->with('penulis:id,name')->where('slug', $slug)->firstOrFail(),
        );
    }
}
