<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case OPERATOR = 'OPERATOR';
    case CUSTOMER = 'CUSTOMER';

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
            self::ADMIN => 'Administrator',
            self::OPERATOR => 'Logistics Operator',
            self::CUSTOMER => 'Customer',
        };
    }

    /**
     * Determine the dashboard route name for this role.
     */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::ADMIN => 'admin.dashboard',
            self::OPERATOR => 'operator.dashboard',
            self::CUSTOMER => 'customer.dashboard',
        };
    }

    /**
     * Determine the dashboard URL path for this role.
     */
    public function dashboardUrl(): string
    {
        return match ($this) {
            self::ADMIN => '/admin/dashboard',
            self::OPERATOR => '/operator/dashboard',
            self::CUSTOMER => '/customer/dashboard',
        };
    }
}
