<?php

namespace App\Enums;

enum DelaySeverity: string
{
    case NONE = 'NONE';
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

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
     * Determine severity category based on delay hours and application configuration.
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
     * Human-readable label.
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

