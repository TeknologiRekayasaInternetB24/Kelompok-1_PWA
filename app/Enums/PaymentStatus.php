<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Dp = 'dp';
    case Lunas = 'lunas';
    case Ditolak = 'ditolak';

    /** Status pembayaran yang dihitung sebagai uang masuk. */
    public static function counted(): array
    {
        return [self::Dp->value, self::Lunas->value];
    }
}
