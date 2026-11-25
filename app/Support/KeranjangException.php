<?php

namespace App\Support;

use RuntimeException;

/** Aturan keranjang dilanggar (menu habis, melewati batas jumlah, dst.). Pesannya aman ditampilkan ke pengguna. */
class KeranjangException extends RuntimeException {}
