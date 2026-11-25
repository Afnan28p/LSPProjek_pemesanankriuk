<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use PDOException;
use Throwable;

/** Mengenali exception yang berarti "database tidak bisa dihubungi" (bukan kesalahan query biasa seperti syntax atau duplikat). */
class GalatKoneksi
{
    /** Kode galat MySQL/PDO untuk koneksi: tidak bisa tersambung, ditolak, putus, terlalu banyak koneksi, akses ditolak, database tidak ada. */
    private const KODE = [2002, 2003, 2006, 2013, 1040, 1044, 1045, 1049];

    public static function karena(Throwable $e): bool
    {
        for ($galat = $e; $galat !== null; $galat = $galat->getPrevious()) {
            if ($galat instanceof PDOException && in_array((int) ($galat->errorInfo[1] ?? 0), self::KODE, true)) {
                return true;
            }

            // Pesan PDO/QueryException berbentuk "SQLSTATE[HY000] [2002] Connection refused ...".
            if (($galat instanceof PDOException || $galat instanceof QueryException)
                && preg_match('/SQLSTATE\[[A-Z0-9]+\] \[(\d+)\]/', $galat->getMessage(), $cocok)
                && in_array((int) $cocok[1], self::KODE, true)) {
                return true;
            }
        }

        return false;
    }
}
