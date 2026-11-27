<?php

namespace App\Enums;

enum KtpStatus: string
{
    case MenungguCek = 'menunggu_cek';
    case Terverifikasi = 'terverifikasi';
    case Ditolak = 'ditolak';
    case Ditahan = 'ditahan';

    /** Pelanggan boleh mengunggah ulang hanya jika belum diverifikasi/ditahan. */
    public function replaceable(): bool
    {
        return in_array($this, [self::MenungguCek, self::Ditolak], true);
    }
}
