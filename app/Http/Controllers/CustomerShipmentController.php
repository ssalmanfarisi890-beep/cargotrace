<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerShipmentController extends Controller
{
    /**
     * Display a specific shipment for the authenticated customer.
     * Enforces strict data isolation via ShipmentPolicy.
     */
    public function show(Shipment $shipment): View
    {
        // Enforce policy check: only admin, operator, or the owning customer
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.location',
            'exceptions',
        ]);

        return view('customer.shipments.show', compact('shipment'));
    }
}
