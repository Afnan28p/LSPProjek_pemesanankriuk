<?php

namespace App\Support;

use RuntimeException;

/** Checkout tidak bisa dilanjutkan karena aturan bisnis (keranjang kosong, menu habis). Pesannya aman ditampilkan ke pelanggan. */
class CheckoutException extends RuntimeException {}
