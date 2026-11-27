<?php

namespace App\Enums;

/**
 * Status pesanan sesuai PRD §5.
 *
 * Sewa : menunggu_verifikasi → dibooking → sedang_disewa → selesai
 * Beli : menunggu_verifikasi → dibayar → selesai
 * Cabang: ditolak, kedaluwarsa, dibatalkan (oleh admin)
 *
 * Kolom `orders.status` tetap string; gunakan ->value saat menulis/query.
 */
enum OrderStatus: string
{
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Dibooking = 'dibooking';
    case Dibayar = 'dibayar';
    case SedangDisewa = 'sedang_disewa';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Dibooking => 'Dibooking',
            self::Dibayar => 'Dibayar',
            self::SedangDisewa => 'Sedang Disewa',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'warning',
            self::Dibooking, self::Dibayar => 'info',
            self::SedangDisewa => 'primary',
            self::Selesai => 'gray',
            self::Ditolak => 'danger',
            self::Kedaluwarsa, self::Dibatalkan => 'gray',
        };
    }

    /** Ikon pendamping badge: status tidak boleh dibedakan dengan warna saja (brief §2.5). */
    public function icon(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'heroicon-m-clock',
            self::Dibooking => 'heroicon-m-calendar-days',
            self::Dibayar => 'heroicon-m-banknotes',
            self::SedangDisewa => 'heroicon-m-arrow-path',
            self::Selesai => 'heroicon-m-check-circle',
            self::Ditolak => 'heroicon-m-x-circle',
            self::Kedaluwarsa => 'heroicon-m-clock',
            self::Dibatalkan => 'heroicon-m-minus-circle',
        };
    }

    /** Transisi yang diizinkan per tipe order. */
    public function canTransitionTo(self $next, string $orderType): bool
    {
        $allowed = match ($this) {
            self::MenungguVerifikasi => [
                $orderType === 'rental' ? self::Dibooking : self::Dibayar,
                self::Ditolak,
                self::Kedaluwarsa,
                self::Dibatalkan,
            ],
            self::Dibooking => [self::SedangDisewa, self::Dibatalkan],
            self::Dibayar => [self::Selesai, self::Dibatalkan],
            self::SedangDisewa => [self::Selesai],
            default => [],
        };

        return in_array($next, $allowed, true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Selesai, self::Ditolak, self::Kedaluwarsa, self::Dibatalkan], true);
    }

    /** Status order sewa yang mengunci stok pada rentang tanggalnya. */
    public static function reservingStock(): array
    {
        return [self::MenungguVerifikasi->value, self::Dibooking->value, self::SedangDisewa->value];
    }

    /** @return array<string,string> value => label (untuk Select / Filter Filament) */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
