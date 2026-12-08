<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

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
     * Label teks yang mudah dibaca oleh pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Open',
            self::INVESTIGATING => 'Investigating',
            self::RESOLVED => 'Resolved',
        };
    }

    /**
     * Mendapatkan daftar status berikutnya yang valid untuk transisi status.
     *
     * @return array<ExceptionStatus>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::INVESTIGATING, self::RESOLVED],
            self::INVESTIGATING => [self::RESOLVED],
            self::RESOLVED => [],
        };
    }

    /**
     * Memeriksa apakah transisi ke status berikutnya diizinkan.
     */
    public function canTransitionTo(ExceptionStatus|string $next): bool
    {
        if (is_string($next)) {
            $next = self::tryFrom($next);
            if (! $next) {
                return false;
            }
        }

        return in_array($next, $this->allowedTransitions(), true);
    }
}
