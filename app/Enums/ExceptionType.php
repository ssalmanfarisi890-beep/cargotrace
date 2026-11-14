<?php

namespace App\Enums;

enum ExceptionType: string
{
    case WEATHER_DELAY = 'WEATHER_DELAY';
    case CUSTOMS_HOLD = 'CUSTOMS_HOLD';
    case DAMAGED = 'DAMAGED';
    case DOCUMENTATION_ISSUE = 'DOCUMENTATION_ISSUE';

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
            self::WEATHER_DELAY => 'Weather Delay',
            self::CUSTOMS_HOLD => 'Customs Hold',
            self::DAMAGED => 'Cargo Damaged',
            self::DOCUMENTATION_ISSUE => 'Documentation Issue',
        };
    }
}

