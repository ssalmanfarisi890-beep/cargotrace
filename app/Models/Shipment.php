<?php

namespace App\Models;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tracking_number',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_category',
        'total_weight',
        'expected_departure',
        'expected_arrival',
        'current_eta',
        'current_status',
        'is_delayed',
        'delay_hours',
        'delay_severity',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_status' => ShipmentStatus::class,
            'delay_severity' => DelaySeverity::class,
            'is_delayed' => 'boolean',
            'delay_hours' => 'integer',
            'total_weight' => 'decimal:2',
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'current_eta' => 'datetime',
        ];
    }

    /**
     * Customer who owns this shipment.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Carrier assigned to transport this shipment.
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    /**
     * Point of origin location.
     */
    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    /**
     * Destination location.
     */
    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    /**
     * Item details inside this cargo shipment.
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * All tracking checkpoint events for this shipment.
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_timestamp', 'desc');
    }

    /**
     * The most recent tracking event.
     */
    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_timestamp');
    }

    /**
     * Exceptions and incidents recorded on this shipment.
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    /**
     * Notifications triggered by this shipment.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Recalculate delay duration and delay severity based on configured thresholds.
     */
    public function refreshDelayMetrics(): void
    {
        if ($this->current_eta && $this->expected_arrival) {
            if ($this->current_eta->lte($this->expected_arrival)) {
                $this->is_delayed = false;
                $this->delay_hours = 0;
                $this->delay_severity = DelaySeverity::NONE;
            } else {
                $diffMinutes = $this->expected_arrival->diffInMinutes($this->current_eta, false);
                $diffHours = (int) max(1, ceil($diffMinutes / 60));

                $this->is_delayed = true;
                $this->delay_hours = $diffHours;
                $this->delay_severity = DelaySeverity::fromDelayHours($diffHours);
            }
        }
    }

    /**
     * Scope query to delayed shipments.
     */
    public function scopeDelayed(Builder $query): Builder
    {
        return $query->where('is_delayed', true);
    }

    /**
     * Scope query to shipments belonging to a specific customer.
     */
    public function scopeForCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }
}
