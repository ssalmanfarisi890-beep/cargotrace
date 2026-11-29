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
     * Get an array of all values.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Human-readable label.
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
     * Get valid next statuses for transition.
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
     * Check if a transition to the next status is permitted.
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
