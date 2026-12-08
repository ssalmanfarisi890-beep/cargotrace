<?php

namespace App\Enums;

enum DelaySeverity: string
{
    case NONE = 'NONE';
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

    /**
     * Mendapatkan array berisi semua nilai enum.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Menentukan kategori tingkat keparahan berdasarkan jam keterlambatan dan konfigurasi aplikasi.
     */
    public static function fromDelayHours(int $hours): self
    {
        $lowMax = config('cargotrace.delay_thresholds.low_max_hours', 6);
        $mediumMax = config('cargotrace.delay_thresholds.medium_max_hours', 24);

        if ($hours <= 0) {
            return self::NONE;
        }

        if ($hours <= $lowMax) {
            return self::LOW;
        }

        if ($hours <= $mediumMax) {
            return self::MEDIUM;
        }

        return self::HIGH;
    }

    /**
     * Label teks yang mudah dibaca oleh pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::NONE => 'No Delay',
            self::LOW => 'Low Severity',
            self::MEDIUM => 'Medium Severity',
            self::HIGH => 'High Severity',
        };
    }
}

