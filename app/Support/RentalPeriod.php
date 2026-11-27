<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Rentang tanggal sewa yang sudah dinormalisasi (Y-m-d, tidak di masa lalu, end > start).
 * Dipakai untuk input GET (katalog/detail) agar input rusak tidak menyebabkan error 500.
 */
final class RentalPeriod
{
    private function __construct(
        public readonly string $start,
        public readonly string $end,
    ) {}

    public static function fromInput(?string $start, ?string $end): self
    {
        $today = CarbonImmutable::today();
        $startDate = self::parse($start) ?? $today;
        if ($startDate->lt($today)) {
            $startDate = $today;
        }

        $endDate = self::parse($end);
        if (! $endDate || $endDate->lte($startDate)) {
            $endDate = $startDate->addDay();
        }

        return new self($startDate->toDateString(), $endDate->toDateString());
    }

    /** Jumlah hari sewa (minimal 1). */
    public function days(): int
    {
        return self::daysBetween($this->start, $this->end);
    }

    public static function daysBetween(string $start, string $end): int
    {
        return max(1, (int) CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)));
    }

    private static function parse(?string $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
