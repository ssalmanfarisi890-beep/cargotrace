<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Atribut yang dapat diisi secara massal (mass assignable).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi model.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Mendapatkan atribut yang harus di-cast ke tipe data tertentu.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Relasi: Daftar pengiriman kargo milik pelanggan ini.
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'customer_id');
    }

    /**
     * Relasi: Peristiwa checkpoint pelacakan yang dicatat oleh pengguna ini.
     */
    public function createdTrackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'created_by');
    }

    /**
     * Relasi: Kendala kargo yang dilaporkan oleh pengguna ini.
     */
    public function createdExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'created_by');
    }

    /**
     * Relasi: Kendala kargo yang diselesaikan oleh pengguna ini.
     */
    public function resolvedExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'resolved_by');
    }

    /**
     * Relasi: Notifikasi yang dikirimkan ke pengguna ini.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Relasi: Log audit yang dipicu oleh aktivitas pengguna ini.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Memeriksa apakah pengguna memiliki peran Administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    /**
     * Memeriksa apakah pengguna memiliki peran Operator Logistik.
     */
    public function isOperator(): bool
    {
        return $this->role === UserRole::OPERATOR;
    }

    /**
     * Memeriksa apakah pengguna memiliki peran Pelanggan (Customer).
     */
    public function isCustomer(): bool
    {
        return $this->role === UserRole::CUSTOMER;
    }

    /**
     * Mendapatkan nama rute dashboard yang sesuai untuk peran pengguna ini.
     */
    public function dashboardRoute(): string
    {
        return $this->role->dashboardRoute();
    }

    /**
     * Mendapatkan URL dashboard yang sesuai untuk peran pengguna ini.
     */
    public function dashboardUrl(): string
    {
        return $this->role->dashboardUrl();
    }
}
