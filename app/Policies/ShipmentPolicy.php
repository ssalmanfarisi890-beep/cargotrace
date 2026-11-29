<?php

namespace App\Policies;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShipmentPolicy
{
    /**
     * Determine whether the user can view any shipments.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the shipment.
     */
    public function view(User $user, Shipment $shipment): bool|Response
    {
        // Admin and Logistics Operators can view all shipments
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        // Customers can only view shipments they own
        if ($user->isCustomer() && (int) $shipment->customer_id === (int) $user->id) {
            return true;
        }

        return Response::deny('You do not have permission to view this shipment.');
    }

    /**
     * Determine whether the user can create shipments.
     */
    public function create(User $user): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return Response::deny('Only administrators and logistics operators can create new shipments.');
    }

    /**
     * Determine whether the user can update the shipment.
     */
    public function update(User $user, Shipment $shipment): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can edit shipments.');
        }

        // Disallow updating if already delivered
        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            return Response::deny('Delivered shipments are final and cannot be modified.');
        }

        return true;
    }

    /**
     * Determine whether the user can delete the shipment.
     */
    public function delete(User $user, Shipment $shipment): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can delete shipments.');
        }

        // Only allow deleting shipments that are still in CREATED status
        if ($shipment->current_status !== ShipmentStatus::CREATED) {
            return Response::deny('Only shipments in CREATED status can be deleted.');
        }

        return true;
    }

    /**
     * Determine whether the user can record a tracking event for the shipment.
     * Allowed only for ADMIN and OPERATOR, and only if shipment is not DELIVERED.
     * Customers are strictly denied (403).
     */
    public function addTrackingEvent(User $user, Shipment $shipment): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can record tracking events.');
        }

        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            return Response::deny('Cannot record tracking events for delivered shipments.');
        }

        return true;
    }

    /**
     * Determine whether the user can manage or correct tracking event records.
     * Allowed only for ADMIN to adjust event descriptions without modifying history.
     */
    public function manageTrackingEvent(User $user): bool|Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('Only administrators can edit tracking event records.');
        }

        return true;
    }

    /**
     * Determine whether the user can update the shipment's estimated arrival (ETA).
     * Permitted only for ADMIN and OPERATOR, and only if shipment is not DELIVERED.
     * Customers are strictly denied (403).
     */
    public function updateEta(User $user, Shipment $shipment): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can update shipment ETA.');
        }

        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            return Response::deny('Cannot update estimated arrival for delivered shipments.');
        }

        return true;
    }
}
