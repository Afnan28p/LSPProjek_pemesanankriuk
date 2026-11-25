<?php

namespace App\Support;

use RuntimeException;

/** Pembayaran tidak bisa dicatat karena aturan bisnis (status pesanan tidak sesuai, jumlah salah). Pesannya aman ditampilkan ke pelanggan. */
class PembayaranException extends RuntimeException {}
