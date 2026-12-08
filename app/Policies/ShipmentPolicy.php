<?php

namespace App\Policies;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShipmentPolicy
{
    /**
     * Menentukan apakah pengguna berhak melihat direktori pengiriman kargo.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Menentukan apakah pengguna berhak melihat rincian pengiriman kargo.
     */
    public function view(User $user, Shipment $shipment): bool|Response
    {
        // Admin dan Operator Logistik dapat melihat seluruh pengiriman
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        // Pelanggan (Customer) hanya dapat melihat pengiriman miliknya sendiri
        if ($user->isCustomer() && (int) $shipment->customer_id === (int) $user->id) {
            return true;
        }

        return Response::deny('You do not have permission to view this shipment.');
    }

    /**
     * Menentukan apakah pengguna berhak membuat pengiriman kargo baru.
     */
    public function create(User $user): bool|Response
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return Response::deny('Only administrators and logistics operators can create new shipments.');
    }

    /**
     * Menentukan apakah pengguna berhak memperbarui data pengiriman kargo.
     */
    public function update(User $user, Shipment $shipment): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can edit shipments.');
        }

        // Tolak pembaruan jika status kargo sudah terkirim (DELIVERED)
        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            return Response::deny('Delivered shipments are final and cannot be modified.');
        }

        return true;
    }

    /**
     * Menentukan apakah pengguna berhak menghapus data pengiriman kargo.
     */
    public function delete(User $user, Shipment $shipment): bool|Response
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return Response::deny('Only administrators and logistics operators can delete shipments.');
        }

        // Hanya izinkan penghapusan untuk pengiriman yang masih berstatus CREATED
        if ($shipment->current_status !== ShipmentStatus::CREATED) {
            return Response::deny('Only shipments in CREATED status can be deleted.');
        }

        return true;
    }

    /**
     * Menentukan apakah pengguna berhak mencatat checkpoint pelacakan baru.
     * Hanya diizinkan untuk ADMIN dan OPERATOR, dan hanya jika kargo belum DELIVERED.
     * Akses Pelanggan (Customer) ditolak secara ketat (403).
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
     * Menentukan apakah pengguna berhak mengoreksi catatan checkpoint pelacakan.
     * Hanya diizinkan bagi ADMIN untuk menyesuaikan deskripsi tanpa mengubah riwayat audit.
     */
    public function manageTrackingEvent(User $user): bool|Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('Only administrators can edit tracking event records.');
        }

        return true;
    }

    /**
     * Menentukan apakah pengguna berhak memperbarui estimasi waktu tiba (ETA) pengiriman kargo.
     * Hanya diizinkan bagi ADMIN dan OPERATOR, dan hanya jika kargo belum DELIVERED.
     * Akses Pelanggan (Customer) ditolak secara ketat (403).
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
