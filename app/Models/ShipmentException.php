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
     * The attributes that are mass assignable.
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
     * Get the attributes that should be cast.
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
     * Shipment affected by this exception.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * User or operator who reported this exception.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * User or operator who resolved this exception.
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Mark exception as resolved by a specific user.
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

