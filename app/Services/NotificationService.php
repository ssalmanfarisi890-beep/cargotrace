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
     * Send a notification to a specific user with deduplication protection.
     * Prevents duplicate alerts if identical notification was created within the last 5 minutes.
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
     * Send notifications to multiple recipients.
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
     * Retrieve all Admin and Operator user IDs for staff-level alerts.
     *
     * @return array<int>
     */
    public function getStaffUserIds(): array
    {
        return User::whereIn('role', [UserRole::ADMIN, UserRole::OPERATOR])->pluck('id')->all();
    }

    /**
     * Trigger alert when a new shipment is registered in the platform.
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
     * Trigger alert when a tracking checkpoint transitions shipment status.
     */
    public function notifyStatusChanged(Shipment $shipment, ShipmentStatus $newStatus, string $locationName): void
    {
        $title = "Shipment Status: {$shipment->tracking_number} is now {$newStatus->label()}";
        $message = "Consignment {$shipment->tracking_number} reached {$locationName}. Current milestone: {$newStatus->label()}.";

        $recipients = [$shipment->customer_id];
        // For final delivery or key operational milestones, also notify staff
        if ($newStatus === ShipmentStatus::DELIVERED || $newStatus === ShipmentStatus::PICKED_UP) {
            $recipients = array_merge($recipients, $this->getStaffUserIds());
        }

        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }

    /**
     * Trigger alert when shipment schedule exceeds threshold into delay condition.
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
     * Trigger alert when a cargo exception / operational incident is logged.
     */
    public function notifyExceptionLogged(Shipment $shipment, ShipmentException $exception): void
    {
        $title = "Cargo Exception Logged: {$shipment->tracking_number}";
        $message = "An incident ({$exception->exception_type->label()} - Severity: {$exception->severity->label()}) has been reported for shipment {$shipment->tracking_number}: {$exception->description}";

        $recipients = array_merge([$shipment->customer_id], $this->getStaffUserIds());
        $this->notifyUsers($recipients, $title, $message, $shipment->id);
    }

    /**
     * Trigger alert when a cargo exception is marked as resolved.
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
