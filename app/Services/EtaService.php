<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EtaService
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Mengevaluasi metrik keterlambatan pengiriman kargo terhadap target waktu tiba (expected arrival).
     * Menggunakan Carbon dengan zona waktu aplikasi untuk kalkulasi yang konsisten dan deterministik.
     *
     * @param Shipment $shipment
     * @return bool True jika kargo terlambat, false jika tepat waktu
     */
    public function evaluateDelay(Shipment $shipment): bool
    {
        $timezone = config('app.timezone', 'UTC');

        // Cadangan: jika current_eta bernilai null, inisialisasi dengan expected_arrival
        if (! $shipment->current_eta && $shipment->expected_arrival) {
            $shipment->current_eta = $shipment->expected_arrival->copy();
        }

        if (! $shipment->current_eta || ! $shipment->expected_arrival) {
            $shipment->is_delayed = false;
            $shipment->delay_hours = 0;
            $shipment->delay_severity = DelaySeverity::NONE;
            return false;
        }

        $expectedArrival = $shipment->expected_arrival->copy()->setTimezone($timezone);
        $currentEta = $shipment->current_eta->copy()->setTimezone($timezone);
        $now = Carbon::now($timezone);

        $comparisonTarget = null;

        if ($currentEta->gt($expectedArrival)) {
            $comparisonTarget = $currentEta;
        } elseif ($shipment->current_status !== ShipmentStatus::DELIVERED && $now->gt($expectedArrival)) {
            // Expected Arrival sudah terlewati, pengiriman belum DELIVERED, dan Current ETA tidak diperbarui melewati jadwal kedatangan
            $comparisonTarget = $now;
        }

        if ($comparisonTarget === null) {
            $shipment->is_delayed = false;
            $shipment->delay_hours = 0;
            $shipment->delay_severity = DelaySeverity::NONE;

            return false;
        }

        $diffMinutes = $expectedArrival->diffInMinutes($comparisonTarget, false);
        $delayHours = (int) max(1, ceil($diffMinutes / 60));

        $lowMax = (int) config('cargotrace.delay_thresholds.low_max_hours', 6);
        $mediumMax = (int) config('cargotrace.delay_thresholds.medium_max_hours', 24);

        $severity = match (true) {
            $delayHours <= $lowMax => DelaySeverity::LOW,
            $delayHours <= $mediumMax => DelaySeverity::MEDIUM,
            default => DelaySeverity::HIGH,
        };

        $shipment->is_delayed = true;
        $shipment->delay_hours = $delayHours;
        $shipment->delay_severity = $severity;

        return true;
    }

    /**
     * Memperbarui estimasi waktu tiba (ETA) pengiriman secara manual disertai pencatatan log audit.
     * Menolak pembaruan jika status kargo sudah DELIVERED untuk menjaga integritas siklus hidup.
     *
     * @param Shipment $shipment
     * @param Carbon $newEta
     * @param string|null $reason
     * @param User $actor
     * @return Shipment
     *
     * @throws ValidationException
     */
    public function updateEta(Shipment $shipment, Carbon $newEta, ?string $reason, User $actor): Shipment
    {
        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            throw ValidationException::withMessages([
                'current_eta' => ['Cannot update estimated arrival for a delivered shipment.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $newEta, $reason, $actor) {
            $oldEta = $shipment->current_eta?->copy();
            $oldIsDelayed = $shipment->is_delayed;
            $oldDelayHours = $shipment->delay_hours;
            $oldSeverity = $shipment->delay_severity;

            $shipment->current_eta = $newEta;
            $this->evaluateDelay($shipment);
            $shipment->save();

            // Beri notifikasi jika pengiriman beralih terlambat atau tingkat keparahannya meningkat
            if ($this->shouldNotifyDelay($oldIsDelayed, $oldSeverity, $shipment)) {
                $this->notificationService->notifyDelayDetected($shipment);
            }

            // Catat riwayat perubahan ke log audit
            $this->auditLogService->record(
                'shipment.eta_updated',
                $shipment,
                [
                    'current_eta' => $oldEta ? $oldEta->toIso8601String() : null,
                    'is_delayed' => $oldIsDelayed,
                    'delay_hours' => $oldDelayHours,
                    'delay_severity' => $oldSeverity ? $oldSeverity->value : null,
                ],
                [
                    'current_eta' => $shipment->current_eta->toIso8601String(),
                    'is_delayed' => $shipment->is_delayed,
                    'delay_hours' => $shipment->delay_hours,
                    'delay_severity' => $shipment->delay_severity->value,
                    'reason' => $reason ? trim($reason) : null,
                ],
                $actor->id
            );

            return $shipment;
        });
    }

    /**
     * Menyinkronkan dan memajukan ETA serta metrik keterlambatan kargo setelah peristiwa checkpoint pelacakan.
     *
     * @param Shipment $shipment
     * @param TrackingEvent $event
     * @param Carbon|null $requestedEta
     * @return Shipment
     */
    public function syncFromTrackingEvent(Shipment $shipment, TrackingEvent $event, ?Carbon $requestedEta = null): Shipment
    {
        $timezone = config('app.timezone', 'UTC');
        $oldIsDelayed = $shipment->is_delayed;
        $oldSeverity = $shipment->delay_severity;

        if ($requestedEta !== null) {
            // Operator secara eksplisit memasukkan estimasi waktu tiba (ETA) evaluasi baru
            $shipment->current_eta = $requestedEta->copy()->setTimezone($timezone);
        } elseif ($event->status === ShipmentStatus::DELIVERED) {
            // Kargo terkirim (DELIVERED): bandingkan waktu kedatangan akhir terhadap target waktu tiba
            $shipment->current_eta = $event->event_timestamp->copy()->setTimezone($timezone);
        } elseif ($event->status !== ShipmentStatus::DELIVERED) {
            // Kargo dalam perjalanan: periksa apakah checkpoint telah melewati ETA saat ini
            $currentEta = $shipment->current_eta ?? $shipment->expected_arrival;

            if ($currentEta && $event->event_timestamp->gt($currentEta)) {
                $bufferHours = (int) config('cargotrace.default_transit_buffer_hours', 12);
                $shipment->current_eta = $event->event_timestamp->copy()->addHours($bufferHours)->setTimezone($timezone);
            }
        }

        $this->evaluateDelay($shipment);
        $shipment->save();

        // Beri notifikasi jika pengiriman beralih terlambat atau tingkat keparahannya meningkat
        if ($this->shouldNotifyDelay($oldIsDelayed, $oldSeverity, $shipment)) {
            $this->notificationService->notifyDelayDetected($shipment);
        }

        return $shipment;
    }

    /**
     * Mengevaluasi dan menyinkronkan status keterlambatan satu pengiriman ke database secara aman.
     * Mencegah notifikasi berulang apabila status terlambat dan tingkat keparahan tidak meningkat.
     */
    public function syncShipmentDelay(Shipment $shipment, bool $notify = true): bool
    {
        $this->evaluateDelay($shipment);

        if (! $shipment->exists || ! $shipment->isDirty(['is_delayed', 'delay_hours', 'delay_severity', 'current_eta'])) {
            return false;
        }

        return DB::transaction(function () use ($shipment, $notify) {
            $locked = Shipment::whereKey($shipment->id)
                ->lockForUpdate()
                ->first(['id', 'is_delayed', 'delay_severity']);

            $oldIsDelayed = $locked ? (bool) $locked->is_delayed : false;
            $oldSeverity = $locked?->delay_severity;

            $shipment->save();

            if ($notify && $this->shouldNotifyDelay($oldIsDelayed, $oldSeverity, $shipment)) {
                $this->notificationService->notifyDelayDetected($shipment);
            }

            return true;
        });
    }

    /**
     * Memperbarui metrik keterlambatan untuk semua pengiriman aktif yang telah melewati expected_arrival.
     */
    public function syncOverdueShipments(bool $notify = true): int
    {
        $timezone = config('app.timezone', 'UTC');
        $now = Carbon::now($timezone);

        $candidates = Shipment::query()
            ->where('current_status', '!=', ShipmentStatus::DELIVERED->value)
            ->whereNotNull('expected_arrival')
            ->where('expected_arrival', '<', $now)
            ->where(function ($query) {
                $query->whereColumn('current_eta', '<=', 'expected_arrival')
                    ->orWhereNull('current_eta')
                    ->orWhere('is_delayed', false);
            })
            ->get();

        $updatedCount = 0;
        foreach ($candidates as $shipment) {
            if ($this->syncShipmentDelay($shipment, $notify)) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Menentukan apakah notifikasi keterlambatan perlu dikirim (awal terlambat atau eskalasi severity).
     */
    protected function shouldNotifyDelay(?bool $oldIsDelayed, ?DelaySeverity $oldSeverity, Shipment $shipment): bool
    {
        if (! $shipment->is_delayed) {
            return false;
        }

        if (! $oldIsDelayed) {
            return true;
        }

        return $this->severityRank($shipment->delay_severity) > $this->severityRank($oldSeverity);
    }

    protected function severityRank(?DelaySeverity $severity): int
    {
        return match ($severity) {
            DelaySeverity::LOW => 1,
            DelaySeverity::MEDIUM => 2,
            DelaySeverity::HIGH => 3,
            default => 0,
        };
    }
}
