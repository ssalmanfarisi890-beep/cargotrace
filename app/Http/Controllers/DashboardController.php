<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Admin Dashboard with system-wide analytics.
     */
    public function admin(): View
    {
        $stats = [
            'total_shipments' => Shipment::count(),
            'total_carriers' => Carrier::count(),
            'total_locations' => Location::count(),
            'total_users' => User::count(),
            'open_exceptions' => ShipmentException::where('status', ExceptionStatus::OPEN)->count(),
        ];

        $recentShipments = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
        ])->latest()->take(6)->get();

        return view('dashboard.admin', compact('stats', 'recentShipments'));
    }

    /**
     * Display the Operator Dashboard with logistics operational metrics.
     */
    public function operator(): View
    {
        $stats = [
            'total_shipments' => Shipment::count(),
            'in_transit' => Shipment::where('current_status', ShipmentStatus::IN_TRANSIT)->count(),
            'picked_up' => Shipment::where('current_status', ShipmentStatus::PICKED_UP)->count(),
            'open_exceptions' => ShipmentException::where('status', ExceptionStatus::OPEN)->count(),
        ];

        $operationalShipments = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'exceptions',
        ])->whereIn('current_status', [
            ShipmentStatus::BOOKED,
            ShipmentStatus::PICKED_UP,
            ShipmentStatus::IN_TRANSIT,
        ])->latest()->get();

        return view('dashboard.operator', compact('stats', 'operationalShipments'));
    }

    /**
     * Display the Customer Dashboard strictly isolated to logged-in customer's shipments.
     */
    public function customer(Request $request): View
    {
        $user = Auth::user();

        // Strict customer data isolation
        $shipments = Shipment::with([
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'exceptions',
        ])->where('customer_id', $user->id)
          ->latest()
          ->get();

        $stats = [
            'total_shipments' => $shipments->count(),
            'active_shipments' => $shipments->whereIn('current_status', [
                ShipmentStatus::BOOKED,
                ShipmentStatus::PICKED_UP,
                ShipmentStatus::IN_TRANSIT,
            ])->count(),
            'delivered_shipments' => $shipments->where('current_status', ShipmentStatus::DELIVERED)->count(),
            'delayed_shipments' => $shipments->where('is_delayed', true)->count(),
        ];

        return view('dashboard.customer', compact('user', 'shipments', 'stats'));
    }
}
