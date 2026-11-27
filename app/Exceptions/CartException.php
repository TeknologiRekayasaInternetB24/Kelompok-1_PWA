<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan yang aman ditampilkan ke pelanggan (stok habis, promo tidak valid, dsb). */
class CartException extends RuntimeException {}
