<?php

namespace App\Policies;

use App\Enums\ExceptionStatus;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShipmentExceptionPolicy
{
    /**
     * Determine whether the user can view any cargo exceptions.
     * Accessible only by Administrators and Logistics Operators.
     */
    public function viewAny(User $user): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return Response::deny('Only administrators and logistics operators can view the exceptions directory.');
    }

    /**
     * Determine whether the user can view the specific cargo exception.
     * Admins and Operators can view all exceptions.
     * Customers can only view exceptions tied to shipments they own.
     */
    public function view(User $user, ShipmentException $exception): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        if ($user->isCustomer() && (int) $exception->shipment->customer_id === (int) $user->id) {
            return true;
        }

        return Response::deny('You do not have permission to view this cargo exception.');
    }

    /**
     * Determine whether the user can report/create a cargo exception.
     * Restricted to Administrators and Logistics Operators.
     */
    public function create(User $user): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return Response::deny('Only administrators and logistics operators can log cargo exceptions.');
    }

    /**
     * Determine whether the user can update the cargo exception status.
     * Restricted to Administrators and Logistics Operators, and rejected if already RESOLVED.
     */
    public function update(User $user, ShipmentException $exception): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can update cargo exceptions.');
        }

        if ($exception->status === ExceptionStatus::RESOLVED) {
            return Response::deny('Resolved exceptions are finalized and cannot be modified.');
        }

        return true;
    }
}
