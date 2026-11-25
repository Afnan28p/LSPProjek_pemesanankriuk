<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Queries\DashboardQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/** Dashboard admin: ringkasan angka dari DashboardQuery (SQL mentah) dan endpoint jumlah item menunggu untuk polling. */
class DashboardController extends Controller
{
    public function index(DashboardQuery $query): View
    {
        $pendapatan = $query->pendapatanTujuhHari();

        return view('admin.dashboard', [
            'ringkasan' => $query->ringkasan(),
            'terlaris' => $query->menuTerlaris(),
            'pendapatan' => $pendapatan,
            'totalPendapatan' => array_sum(array_column($pendapatan, 'pendapatan')),
        ]);
    }

    /** Dipanggil JavaScript tiap 15 detik: memperbarui badge sidebar dan memunculkan toast bila jumlahnya naik. */
    public function menunggu(DashboardQuery $query): JsonResponse
    {
        $jumlah = $query->menunggu();

        return response()->json($jumlah + ['total' => array_sum($jumlah)])->header('Cache-Control', 'no-store');
    }
}
