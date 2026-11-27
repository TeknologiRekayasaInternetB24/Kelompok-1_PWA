<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran alur pesanan (transisi status tidak valid, syarat serah terima belum terpenuhi, dsb). */
class OrderFlowException extends RuntimeException {}
