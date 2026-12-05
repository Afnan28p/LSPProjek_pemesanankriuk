<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DaftarApiRequest;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    public function index(DaftarApiRequest $request): AnonymousResourceCollection
    {
        $query = Menu::query()->with('kategori');

        if ($request->filled('kategori')) {
            $query->whereHas('kategori', fn ($k) => $k->where('slug', $request->validated('kategori')));
        }

        if ($request->filled('q')) {
            // % dan _ dari pengguna dianggap huruf biasa, bukan karakter pencarian SQL.
            $query->where('nama', 'like', '%'.addcslashes($request->validated('q'), '%_\\').'%');
        }

        if ($request->has('tersedia')) {
            $query->where('tersedia', $request->boolean('tersedia'));
        }

        match ($request->validated('urutan', 'populer')) {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default => $query->orderByDesc('populer'),
        };

        $query->orderBy('nama')->orderBy('id');

        return MenuResource::collection($query->paginate($request->perHalaman(12))->withQueryString());
    }

    public function show(string $slug): MenuResource
    {
        return new MenuResource(Menu::query()->with('kategori')->where('slug', $slug)->firstOrFail());
    }
}
