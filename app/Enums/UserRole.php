<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case OPERATOR = 'OPERATOR';
    case CUSTOMER = 'CUSTOMER';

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
            self::ADMIN => 'Administrator',
            self::OPERATOR => 'Logistics Operator',
            self::CUSTOMER => 'Customer',
        };
    }

    /**
     * Menentukan nama rute dashboard untuk peran (role) ini.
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
     * Menentukan path URL dashboard untuk peran (role) ini.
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
