<?php

namespace App\Models;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    use HasFactory;

    /**
     * Atribut yang dapat diisi secara massal (mass assignable).
     *
     * @var list<string>
     */
    protected $fillable = [
        'shipment_id',
        'exception_type',
        'description',
        'severity',
        'status',
        'created_by',
        'resolved_by',
        'resolved_at',
    ];

    /**
     * Mendapatkan atribut yang harus di-cast ke tipe data tertentu.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exception_type' => ExceptionType::class,
            'severity' => DelaySeverity::class,
            'status' => ExceptionStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Relasi: Pengiriman kargo yang terdampak oleh kendala ini.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * Relasi: Pengguna atau operator yang melaporkan kendala ini.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi: Pengguna atau operator yang menyelesaikan kendala ini.
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Menandai kendala kargo telah diselesaikan oleh pengguna tertentu.
     */
    public function markAsResolved(User $user): void
    {
        $this->update([
            'status' => ExceptionStatus::RESOLVED,
            'resolved_by' => $user->id,
            'resolved_at' => now(),
        ]);
    }

    /**
     * Scope query to active (open or investigating) exceptions.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ExceptionStatus::OPEN,
            ExceptionStatus::INVESTIGATING,
        ]);
    }
}

