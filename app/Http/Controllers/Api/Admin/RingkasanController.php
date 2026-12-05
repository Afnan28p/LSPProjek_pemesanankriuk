<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Queries\DashboardQuery;
use Illuminate\Http\JsonResponse;

/** Angka dashboard admin dalam bentuk JSON. Query SQL-nya sama dengan dashboard web (DashboardQuery). */
class RingkasanController extends Controller
{
    public function __invoke(DashboardQuery $query): JsonResponse
    {
        return response()->json(['data' => [
            'ringkasan' => $query->ringkasan(),
            'menunggu' => $query->menunggu(),
            'menu_terlaris' => $query->menuTerlaris(),
            'pendapatan_tujuh_hari' => $query->pendapatanTujuhHari(),
        ]])->header('Cache-Control', 'no-store');
    }
}
