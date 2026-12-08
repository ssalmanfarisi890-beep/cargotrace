<?php

namespace App\Policies;

use App\Enums\ExceptionStatus;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShipmentExceptionPolicy
{
    /**
     * Menentukan apakah pengguna berhak melihat direktori kendala kargo.
     * Hanya dapat diakses oleh Administrator dan Operator Logistik.
     */
    public function viewAny(User $user): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return Response::deny('Only administrators and logistics operators can view the exceptions directory.');
    }

    /**
     * Menentukan apakah pengguna berhak melihat rincian kendala kargo tertentu.
     * Admin dan Operator dapat melihat seluruh kendala kargo.
     * Pelanggan (Customer) hanya dapat melihat kendala pada pengiriman miliknya sendiri.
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
     * Menentukan apakah pengguna berhak melaporkan kendala kargo baru.
     * Dibatasi hanya untuk Administrator dan Operator Logistik.
     */
    public function create(User $user): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return Response::deny('Only administrators and logistics operators can log cargo exceptions.');
    }

    /**
     * Menentukan apakah pengguna berhak memperbarui status kendala kargo.
     * Dibatasi hanya untuk Administrator dan Operator Logistik, serta ditolak jika status sudah RESOLVED.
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
