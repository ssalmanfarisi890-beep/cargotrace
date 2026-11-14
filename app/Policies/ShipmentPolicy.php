<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShipmentPolicy
{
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
}
