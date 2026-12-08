<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case CREATED = 'CREATED';
    case BOOKED = 'BOOKED';
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';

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
            self::CREATED => 'Created',
            self::BOOKED => 'Booked',
            self::PICKED_UP => 'Picked Up',
            self::IN_TRANSIT => 'In Transit',
            self::DELIVERED => 'Delivered',
        };
    }

    /**
     * Mendapatkan daftar status berikutnya yang valid untuk transisi status.
     *
     * @return array<ShipmentStatus>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::CREATED => [self::BOOKED],
            self::BOOKED => [self::PICKED_UP],
            self::PICKED_UP => [self::IN_TRANSIT],
            self::IN_TRANSIT => [self::IN_TRANSIT, self::DELIVERED],
            self::DELIVERED => [],
        };
    }

    /**
     * Memeriksa apakah transisi ke status berikutnya diizinkan.
     */
    public function canTransitionTo(ShipmentStatus|string $nextStatus): bool
    {
        if (is_string($nextStatus)) {
            $nextStatus = self::tryFrom($nextStatus);
            if (! $nextStatus) {
                return false;
            }
        }

        return in_array($nextStatus, $this->allowedTransitions(), true);
    }
}
