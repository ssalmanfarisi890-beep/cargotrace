<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;

class NotificationService
{
    /**
     * Mengirimkan notifikasi ke pengguna tertentu dengan perlindungan anti-duplikasi.
     * Mencegah notifikasi ganda jika notifikasi identik telah dibuat dalam 5 menit terakhir.
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param int|null $shipmentId
     * @return Notification|null
     */
    public function notify(int $userId, string $title, string $message, ?int $shipmentId = null): ?Notification
    {
        $recentDuplicate = Notification::where('user_id', $userId)
            ->where('shipment_id', $shipmentId)
            ->where('title', $title)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();

        if ($recentDuplicate) {
            return null;
        }

        return Notification::create([
            'user_id' => $userId,
            'shipment_id' => $shipmentId,
            'title' => trim($title),
            'message' => trim($message),
            'is_read' => false,
        ]);
    }

    /**
     * Mengirimkan notifikasi ke banyak penerima sekaligus.
     *
     * @param array<int> $userIds
     * @param string $title
     * @param string $message
     * @param int|null $shipmentId
     * @return array<Notification>
     */
    public function notifyUsers(array $userIds, string $title, string $message, ?int $shipmentId = null): array
    {
        $uniqueUserIds = array_unique(array_filter($userIds));
        $created = [];

        foreach ($uniqueUserIds as $userId) {
            $notification = $this->notify((int) $userId, $title, $message, $shipmentId);
            if ($notification !== null) {
                $created[] = $notification;
            }
        }

        return $created;
    }

    /**
     * Mengambil seluruh ID pengguna Admin dan Operator untuk notifikasi tingkat staf.
     *
     * @return array<int>
     */
    public function getStaffUserIds(): array
    {
        return User::whereIn('role', [UserRole::ADMIN, UserRole::OPERATOR])->pluck('id')->all();
    }

    /**
     * Picu notifikasi saat pengiriman kargo baru berhasil didaftarkan ke sistem.
     */
    public function notifyShipmentCreated(Shipment $shipment): void
    {
        $title = "Shipment Registered: {$shipment->tracking_number}";
        $originCity = $shipment->originLocation?->city ?? 'Origin';
        $destCity = $shipment->destinationLocation?->city ?? 'Destination';
        $message = "Consignment {$shipment->tracking_number} ({$shipment->cargo_category}) has been created for route {$originCity} -> {$destCity}.";

        $recipients = array_merge([$shipment->customer_id], $this->getStaffUserIds());
        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }

    /**
     * Picu notifikasi saat checkpoint pelacakan mengubah status siklus pengiriman kargo.
     */
    public function notifyStatusChanged(Shipment $shipment, ShipmentStatus $newStatus, string $locationName): void
    {
        $title = "Shipment Status: {$shipment->tracking_number} is now {$newStatus->label()}";
        $message = "Consignment {$shipment->tracking_number} reached {$locationName}. Current milestone: {$newStatus->label()}.";

        $recipients = [$shipment->customer_id];
        // Untuk pengiriman selesai atau milestone penting, beri tahu staf juga
        if ($newStatus === ShipmentStatus::DELIVERED || $newStatus === ShipmentStatus::PICKED_UP) {
            $recipients = array_merge($recipients, $this->getStaffUserIds());
        }

        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }

    /**
     * Picu notifikasi saat jadwal kargo melewati batas toleransi menjadi terlambat.
     */
    public function notifyDelayDetected(Shipment $shipment): void
    {
        $title = "Delay Advisory: {$shipment->tracking_number} ({$shipment->delay_severity->label()})";
        $etaFormatted = $shipment->current_eta ? $shipment->current_eta->format('M d, Y H:i') : 'TBD';
        $message = "Shipment {$shipment->tracking_number} is delayed by +{$shipment->delay_hours}h. Revised estimated arrival: {$etaFormatted}.";

        $recipients = array_merge([$shipment->customer_id], $this->getStaffUserIds());
        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }

    /**
     * Picu notifikasi saat kendala kargo / insiden operasional dilaporkan.
     */
    public function notifyExceptionLogged(Shipment $shipment, ShipmentException $exception): void
    {
        $title = "Cargo Exception Logged: {$shipment->tracking_number}";
        $message = "An incident ({$exception->exception_type->label()} - Severity: {$exception->severity->label()}) has been reported for shipment {$shipment->tracking_number}: {$exception->description}";

        $recipients = array_merge([$shipment->customer_id], $this->getStaffUserIds());
        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }

    /**
     * Picu notifikasi saat kendala kargo ditandai telah selesai (RESOLVED).
     */
    public function notifyExceptionResolved(Shipment $shipment, ShipmentException $exception, ?User $resolver = null): void
    {
        $title = "Cargo Exception Resolved: {$shipment->tracking_number}";
        $resolverName = $resolver?->name ?? 'Operations Team';
        $message = "The exception ({$exception->exception_type->label()}) for shipment {$shipment->tracking_number} has been resolved by {$resolverName}.";

        $recipients = array_merge([$shipment->customer_id], $this->getStaffUserIds());
        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }
}
