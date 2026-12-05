<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KategoriResource;
use App\Models\Kategori;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KategoriController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return KategoriResource::collection(
            Kategori::query()->withCount('menu')->orderBy('urutan')->orderBy('nama')->get(),
        );
    }
}
