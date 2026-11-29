<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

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
            self::OPEN => 'Open',
            self::INVESTIGATING => 'Investigating',
            self::RESOLVED => 'Resolved',
        };
    }

    /**
     * Get valid next statuses for transition.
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
     * Check if transition to next status is permitted.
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
