<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\KesehatanSistem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Halaman Kesehatan sistem: status database, disk, memori, lingkungan, waktu respons, dan log alert. */
class KesehatanController extends Controller
{
    public function index(Request $request, KesehatanSistem $kesehatan): View
    {
        $hasil = $kesehatan->periksa();

        // partial=1: hanya isi yang diperbarui otomatis (auto-refresh dan tombol Periksa ulang), tanpa kerangka halaman.
        return view($request->boolean('partial') ? 'admin.kesehatan._isi' : 'admin.kesehatan.index', ['hasil' => $hasil]);
    }
}
