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
     * Atribut yang dapat diisi secara massal (mass assignable).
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
     * Mendapatkan atribut yang harus di-cast ke tipe data tertentu.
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
     * Relasi: Pelanggan (Customer) pemilik pengiriman kargo ini.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Relasi: Kurir ekspedisi yang ditugaskan mengangkut kargo ini.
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
     * Relasi: Rincian item barang di dalam pengiriman kargo ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Relasi: Seluruh riwayat peristiwa checkpoint pelacakan untuk kargo ini.
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_timestamp', 'desc');
    }

    /**
     * Relasi: Checkpoint pelacakan kargo yang paling baru.
     */
    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_timestamp');
    }

    /**
     * Relasi: Kendala dan insiden operasional yang tercatat pada kargo ini.
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    /**
     * Relasi: Notifikasi yang dipicu oleh pengiriman kargo ini.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Menghitung ulang durasi dan tingkat keparahan keterlambatan berdasarkan ambang batas konfigurasi.
     */
    public function refreshDelayMetrics(): void
    {
        if (! $this->current_eta && $this->expected_arrival) {
            $this->current_eta = $this->expected_arrival->copy();
        }

        if (! $this->current_eta || ! $this->expected_arrival) {
            return;
        }

        $timezone = config('app.timezone', 'UTC');
        $expectedArrival = $this->expected_arrival->copy()->setTimezone($timezone);
        $currentEta = $this->current_eta->copy()->setTimezone($timezone);
        $now = Carbon::now($timezone);

        $comparisonTarget = null;
        if ($currentEta->gt($expectedArrival)) {
            $comparisonTarget = $currentEta;
        } elseif ($this->current_status !== ShipmentStatus::DELIVERED && $now->gt($expectedArrival)) {
            $comparisonTarget = $now;
        }

        if ($comparisonTarget === null) {
            $this->is_delayed = false;
            $this->delay_hours = 0;
            $this->delay_severity = DelaySeverity::NONE;

            return;
        }

        $diffMinutes = $expectedArrival->diffInMinutes($comparisonTarget, false);
        $diffHours = (int) max(1, ceil($diffMinutes / 60));

        $this->is_delayed = true;
        $this->delay_hours = $diffHours;
        $this->delay_severity = DelaySeverity::fromDelayHours($diffHours);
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
